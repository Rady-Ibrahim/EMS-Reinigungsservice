<?php

namespace Tests\Feature\Api;

use App\Enums\AssigneeRoleEnum;
use App\Enums\ExtraAuftragStatusEnum;
use App\Enums\ExtraExecutionStatusEnum;
use App\Enums\FileCategoryEnum;
use App\Enums\FileVisibilityEnum;
use App\Models\Customer;
use App\Models\CustomerLocation;
use App\Models\Document;
use App\Models\ExtraAuftrag;
use App\Models\ExtraAuftragAssignee;
use App\Models\ExtraAuftragExecution;
use App\Models\GpsPoint;
use App\Models\TravelTrack;
use App\Models\User;
use App\Services\ExtraAuftragService;
use App\Services\TravelTimeCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExtraAuftragApiTest extends TestCase
{
    use RefreshDatabase;

    // ── Index ──────────────────────────────────────────────────────────────

    public function test_employee_sees_only_their_assigned_orders(): void
    {
        $leader = User::factory()->vorarbeiter()->create();
        $other = User::factory()->mitarbeiter()->create();

        $order1 = ExtraAuftrag::factory()->create();
        $order2 = ExtraAuftrag::factory()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order1->id,
            'user_id' => $leader->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);
        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order2->id,
            'user_id' => $other->id,
            'role_in_order' => AssigneeRoleEnum::Member,
        ]);

        Sanctum::actingAs($leader);
        $response = $this->getJson('/api/v1/extra-orders');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    // ── Financial data isolation ──────────────────────────────────────────

    public function test_financial_data_never_exposed_in_api_response(): void
    {
        $leader = User::factory()->vorarbeiter()->create();
        $order = ExtraAuftrag::factory()->withFinancials(800, 450)->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);

        Sanctum::actingAs($leader);
        $data = $this->getJson('/api/v1/extra-orders')->json('data.0');

        $this->assertArrayNotHasKey('price', $data);
        $this->assertArrayNotHasKey('internal_cost', $data);
        $this->assertArrayNotHasKey('internal_notes', $data);
    }

    // ── Travel: full workflow ─────────────────────────────────────────────

    public function test_employee_can_start_travel_and_arrive(): void
    {
        $employee = User::factory()->mitarbeiter()->create();
        $order = ExtraAuftrag::factory()->withTravelTimePaid()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $employee->id,
            'role_in_order' => AssigneeRoleEnum::Member,
        ]);

        Sanctum::actingAs($employee);

        // Start travel
        $this->postJson("/api/v1/extra-orders/{$order->id}/travel/start", [
            'gps_departure_lat' => 48.137154,
            'gps_departure_lng' => 11.576124,
        ])->assertStatus(201)
            ->assertJsonPath('data.is_paid', false);

        // Record arrival
        $response = $this->postJson("/api/v1/extra-orders/{$order->id}/travel/arrive", [
            'gps_arrival_lat' => 48.200000,
            'gps_arrival_lng' => 11.600000,
        ])->assertStatus(200);

        $track = $response->json('data');

        $this->assertNotNull($track['travel_minutes']);
        $this->assertTrue($track['is_paid']); // is_travel_time_paid = true on order
    }

    public function test_repeated_travel_start_is_idempotent_and_does_not_duplicate_the_track(): void
    {
        $employee = User::factory()->mitarbeiter()->create();
        $order = ExtraAuftrag::factory()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $employee->id,
            'role_in_order' => AssigneeRoleEnum::Member,
        ]);

        Sanctum::actingAs($employee);

        $uuid = (string) Str::uuid();
        $payload = [
            'offline_uuid'      => $uuid,
            'gps_departure_lat' => 48.137154,
            'gps_departure_lng' => 11.576124,
        ];

        $first = $this->postJson("/api/v1/extra-orders/{$order->id}/travel/start", $payload)
            ->assertStatus(201)
            ->assertJsonPath('data.is_paid', false);

        $second = $this->postJson("/api/v1/extra-orders/{$order->id}/travel/start", $payload)
            ->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, TravelTrack::where('extra_auftrag_id', $order->id)
            ->where('user_id', $employee->id)
            ->count());
    }

    public function test_travel_start_after_arrival_is_a_conflict_not_a_server_error(): void
    {
        $employee = User::factory()->mitarbeiter()->create();
        $order = ExtraAuftrag::factory()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $employee->id,
            'role_in_order' => AssigneeRoleEnum::Member,
        ]);

        Sanctum::actingAs($employee);

        $this->postJson("/api/v1/extra-orders/{$order->id}/travel/start")->assertStatus(201);
        $this->postJson("/api/v1/extra-orders/{$order->id}/travel/arrive")->assertOk();

        $this->postJson("/api/v1/extra-orders/{$order->id}/travel/start")
            ->assertStatus(409);

        $this->assertSame(1, TravelTrack::where('extra_auftrag_id', $order->id)
            ->where('user_id', $employee->id)
            ->count());
    }

    public function test_duplicate_gps_point_offline_uuid_is_handled_idempotently(): void
    {
        $employee = User::factory()->mitarbeiter()->create();
        $order = ExtraAuftrag::factory()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $employee->id,
            'role_in_order' => AssigneeRoleEnum::Member,
        ]);

        Sanctum::actingAs($employee);

        $trackResponse = $this->postJson("/api/v1/extra-orders/{$order->id}/travel/start");
        $trackId = $trackResponse->json('data.id');
        $offlineUuid = (string) Str::uuid();
        $point = [
            'latitude'     => 48.137154,
            'longitude'    => 11.576124,
            'recorded_at'  => now()->toIso8601String(),
            'offline_uuid' => $offlineUuid,
        ];

        $first = $this->postJson("/api/v1/travel-tracks/{$trackId}/gps", $point)
            ->assertStatus(201)
            ->assertJsonPath('data.offline_uuid', $offlineUuid);

        $this->postJson("/api/v1/travel-tracks/{$trackId}/gps", $point)
            ->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'));

        $batch = $this->postJson("/api/v1/travel-tracks/{$trackId}/gps/batch", [
            'points' => [$point, $point],
        ])->assertStatus(201);

        $this->assertSame(0, $batch->json('points_created'));
        $this->assertSame(1, GpsPoint::where('travel_track_id', $trackId)->count());
    }

    public function test_travel_minutes_frozen_regardless_of_order_setting_change(): void
    {
        $employee = User::factory()->mitarbeiter()->create();
        $order = ExtraAuftrag::factory()->withTravelTimePaid()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $employee->id,
            'role_in_order' => AssigneeRoleEnum::Member,
        ]);

        Sanctum::actingAs($employee);

        $this->postJson("/api/v1/extra-orders/{$order->id}/travel/start");
        $this->postJson("/api/v1/extra-orders/{$order->id}/travel/arrive");

        // Admin changes setting AFTER arrival
        $order->update(['is_travel_time_paid' => false]);

        // Travel track is_paid should still be TRUE (frozen at arrival)
        $track = TravelTrack::where('extra_auftrag_id', $order->id)
            ->where('user_id', $employee->id)
            ->first();

        $this->assertTrue($track->is_paid, 'is_paid must be frozen at arrival time');
    }

    // ── Mandatory Vorarbeiter Validation ──────────────────────────────────

    public function test_order_cannot_be_created_without_leader(): void
    {
        $service = app(ExtraAuftragService::class);

        $customer = Customer::factory()->create();
        $location = CustomerLocation::factory()->create(['customer_id' => $customer->id]);
        $admin = User::factory()->administrator()->create();
        $member = User::factory()->mitarbeiter()->create();

        $this->expectException(ValidationException::class);

        $service->create([
            'customer_id' => $customer->id,
            'location_id' => $location->id,
            'created_by' => $admin->id,
            'title' => 'Test Order',
            'order_type' => 'other',
            'scheduled_date' => now()->toDateString(),
        ], [
            ['user_id' => $member->id, 'role_in_order' => 'member'], // no leader!
        ]);
    }

    public function test_order_created_successfully_with_leader(): void
    {
        $service = app(ExtraAuftragService::class);
        $customer = Customer::factory()->create();
        $location = CustomerLocation::factory()->create(['customer_id' => $customer->id]);
        $admin = User::factory()->administrator()->create();
        $leader = User::factory()->vorarbeiter()->create();
        $member = User::factory()->mitarbeiter()->create();

        $order = $service->create([
            'customer_id' => $customer->id,
            'location_id' => $location->id,
            'created_by' => $admin->id,
            'title' => 'Test Grundreinigung',
            'order_type' => 'deep_clean',
            'scheduled_date' => now()->toDateString(),
        ], [
            ['user_id' => $leader->id, 'role_in_order' => 'leader'],
            ['user_id' => $member->id, 'role_in_order' => 'member'],
        ]);

        $this->assertEquals(2, $order->assignees()->count());
        $this->assertTrue($order->hasLeader());
        $this->assertEquals(ExtraAuftragStatusEnum::Assigned, $order->status);
    }

    // ── Leader-only actions ───────────────────────────────────────────────

    public function test_member_cannot_close_order(): void
    {
        $leader = User::factory()->vorarbeiter()->create();
        $member = User::factory()->mitarbeiter()->create();
        $order = ExtraAuftrag::factory()->withEmptyChecklist()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);
        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $member->id,
            'role_in_order' => AssigneeRoleEnum::Member,
        ]);

        Sanctum::actingAs($member);

        $this->expectException(\RuntimeException::class);

        $service = app(ExtraAuftragService::class);
        $service->completeOrder($order, $member->id, []);
    }

    // ── Closure validation: photos + checklist required ───────────────────

    public function test_order_cannot_close_without_before_photos(): void
    {
        $leader = User::factory()->vorarbeiter()->create();
        $order = ExtraAuftrag::factory()->withEmptyChecklist()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);

        // Create execution WITHOUT before_photos
        ExtraAuftragExecution::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'status' => ExtraExecutionStatusEnum::Working,
            'before_photos' => null,
            'after_photos' => ['photo1.jpg'],
            'checklist_items' => [],
        ]);

        $service = app(ExtraAuftragService::class);

        $this->expectException(ValidationException::class);
        $service->completeOrder($order, $leader->id, []);
    }

    public function test_order_cannot_close_with_incomplete_checklist(): void
    {
        $leader = User::factory()->vorarbeiter()->create();
        $order = ExtraAuftrag::factory()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);

        // Execution with checklist not fully completed
        ExtraAuftragExecution::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'status' => ExtraExecutionStatusEnum::Working,
            'before_photos' => ['before.jpg'],
            'after_photos' => ['after.jpg'],
            'checklist_items' => [
                ['task' => 'Task 1', 'completed' => true],
                ['task' => 'Task 2', 'completed' => false], // incomplete
            ],
        ]);

        $service = app(ExtraAuftragService::class);

        $this->expectException(ValidationException::class);
        $service->completeOrder($order, $leader->id, []);
    }

    // ── Travel time calculation ───────────────────────────────────────────

    public function test_unpaid_travel_not_counted_in_paid_minutes(): void
    {
        $calculator = app(TravelTimeCalculatorService::class);

        $order = ExtraAuftrag::factory()->create(['is_travel_time_paid' => false]);

        $track = new TravelTrack([
            'travel_minutes' => 45,
            'is_paid' => false,
        ]);

        $execution = new ExtraAuftragExecution([
            'work_minutes' => 120,
        ]);

        $paidMinutes = $calculator->calculatePaidMinutes($execution, $track);
        $this->assertEquals(120, $paidMinutes);
    }

    public function test_paid_travel_adds_to_paid_minutes(): void
    {
        $calculator = app(TravelTimeCalculatorService::class);

        $track = new TravelTrack([
            'travel_minutes' => 45,
            'is_paid' => true,
        ]);

        $execution = new ExtraAuftragExecution([
            'work_minutes' => 120,
        ]);

        $paidMinutes = $calculator->calculatePaidMinutes($execution, $track);
        $this->assertEquals(165, $paidMinutes); // 120 + 45
    }

    // ── Documents: intern and extern sections ─────────────────────────────

    public function test_extra_order_detail_exposes_only_extern_documents(): void
    {
        $leader = User::factory()->vorarbeiter()->create();
        $order = ExtraAuftrag::factory()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);

        Document::create([
            'documentable_type' => $order->getMorphClass(),
            'documentable_id' => $order->id,
            'uploaded_by' => $leader->id,
            'title' => 'Kalkulation',
            'file_path' => 'documents/extra_auftrag/'.$order->id.'/intern.pdf',
            'original_name' => 'intern.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'visibility' => FileVisibilityEnum::Intern->value,
            'category' => FileCategoryEnum::Other->value,
        ]);

        Document::create([
            'documentable_type' => $order->getMorphClass(),
            'documentable_id' => $order->id,
            'uploaded_by' => $leader->id,
            'title' => 'Sicherheitsblatt',
            'file_path' => 'documents/extra_auftrag/'.$order->id.'/extern.pdf',
            'original_name' => 'extern.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 2048,
            'visibility' => FileVisibilityEnum::Extern->value,
            'category' => FileCategoryEnum::Instructions->value,
        ]);

        Sanctum::actingAs($leader);
        $response = $this->getJson("/api/v1/extra-orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.documents')
            ->assertJsonPath('data.documents.0.title', 'Sicherheitsblatt');

        $this->assertStringNotContainsString('Kalkulation', $response->getContent());
    }

    public function test_extra_order_intern_document_download_returns_404(): void
    {
        $leader = User::factory()->vorarbeiter()->create();
        $order = ExtraAuftrag::factory()->create();

        ExtraAuftragAssignee::create([
            'extra_auftrag_id' => $order->id,
            'user_id' => $leader->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);

        $doc = Document::create([
            'documentable_type' => $order->getMorphClass(),
            'documentable_id' => $order->id,
            'uploaded_by' => $leader->id,
            'title' => 'Intern',
            'file_path' => 'documents/extra_auftrag/'.$order->id.'/intern.pdf',
            'original_name' => 'intern.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'visibility' => FileVisibilityEnum::Intern->value,
            'category' => FileCategoryEnum::Other->value,
        ]);

        Sanctum::actingAs($leader);
        $this->getJson("/api/v1/extra-orders/{$order->id}/documents/{$doc->id}/download")
            ->assertStatus(404);
    }

    public function test_return_trip_never_counted(): void
    {
        // Return trip logic: only one TravelTrack per employee — no return tracking
        $calculator = app(TravelTimeCalculatorService::class);

        $track = new TravelTrack([
            'travel_minutes' => 60, // outbound only
            'is_paid' => true,
        ]);

        $execution = new ExtraAuftragExecution([
            'work_minutes' => 180,
        ]);

        $paidMinutes = $calculator->calculatePaidMinutes($execution, $track);

        // Only outbound 60 minutes added — no return
        $this->assertEquals(240, $paidMinutes);
        $this->assertEquals(4.0, $calculator->minutesToHours($paidMinutes));
    }
}
