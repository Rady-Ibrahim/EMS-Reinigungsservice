<?php

namespace Tests\Feature;

use App\Enums\AssigneeRoleEnum;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ExtraAuftrag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyPortalAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_sign_in_with_its_own_email_and_password(): void
    {
        $company = Company::factory()->create([
            'name' => 'Alpha GmbH',
            'email' => 'alpha@example.de',
            'password' => 'Password1',
        ]);
        User::factory()->mitarbeiter()->create([
            'name' => 'Mona Alpha',
            'company_id' => $company->id,
        ]);

        $this->get(route('company.login'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertViewIs('admin.auth.login')
            ->assertSee(__('auth.portal_login_hint'));

        $this->post(route('admin.login.post'), [
            'email' => 'alpha@example.de',
            'password' => 'Password1',
        ])->assertRedirect(route('company.dashboard'));

        $this->assertAuthenticatedAs($company, 'company');
        $this->assertGuest('web');

        $this->get(route('company.dashboard'))
            ->assertOk()
            ->assertSee('Alpha GmbH')
            ->assertSee('Mona Alpha');
    }

    public function test_company_sees_only_its_own_employees_and_work(): void
    {
        $company = Company::factory()->create(['name' => 'Alpha GmbH']);
        $other = Company::factory()->create(['name' => 'Beta GmbH']);

        $own = User::factory()->mitarbeiter()->create([
            'name' => 'Mona Alpha',
            'company_id' => $company->id,
        ]);
        $stranger = User::factory()->mitarbeiter()->create([
            'name' => 'Seconds Beta',
            'company_id' => $other->id,
        ]);

        $customer = Customer::factory()->create(['name' => 'Geheimkunde']);
        $order = ExtraAuftrag::factory()->create([
            'title' => 'Alpha Auftrag',
            'company_id' => $company->id,
            'customer_id' => $customer->id,
        ]);
        $order->assignees()->create([
            'user_id' => $own->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);

        $this->actingAs($company, 'company')
            ->get(route('company.dashboard'))
            ->assertOk()
            ->assertSee('Mona Alpha')
            ->assertSee('Alpha Auftrag')
            ->assertDontSee('Seconds Beta');

        $this->actingAs($company, 'company')
            ->get(route('company.employees.show', $own))
            ->assertOk()
            ->assertSee('Alpha Auftrag');

        $this->actingAs($company, 'company')
            ->get(route('company.employees.show', $stranger))
            ->assertNotFound();
    }

    public function test_inactive_company_cannot_sign_in(): void
    {
        Company::factory()->create([
            'email' => 'inactive@example.de',
            'password' => 'Password1',
            'is_active' => false,
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.login.post'), [
                'email' => 'inactive@example.de',
                'password' => 'Password1',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->get(route('company.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_company_form_can_set_credentials_without_logging_the_password(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)
            ->post(route('admin.companies.store'), [
                'name' => 'Credentials GmbH',
                'email' => 'office@credentials.de',
                'password' => 'Password1',
            ])
            ->assertRedirect(route('admin.companies.index'));

        $company = Company::where('email', 'office@credentials.de')->firstOrFail();
        $this->assertTrue(password_verify('Password1', $company->getAuthPassword()));
        $this->assertNull(AuditLog::first()->new_values['password'] ?? null);
    }

    public function test_employee_profile_shows_company_and_assigned_jobs(): void
    {
        $admin = User::factory()->administrator()->create();
        $company = Company::factory()->create(['name' => 'Alpha GmbH']);
        $employee = User::factory()->mitarbeiter()->create([
            'name' => 'Mona Alpha',
            'company_id' => $company->id,
        ]);
        $employee->employeeProfile->update(['address' => 'Hauptstr. 1']);

        $order = ExtraAuftrag::factory()->create(['title' => 'Profile Auftrag']);
        $order->assignees()->create([
            'user_id' => $employee->id,
            'role_in_order' => AssigneeRoleEnum::Leader,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employees.show', $employee))
            ->assertOk()
            ->assertSee('Alpha GmbH')
            ->assertSee('Hauptstr. 1')
            ->assertSee('Profile Auftrag');
    }

    public function test_pagination_uses_the_admin_theme_on_list_pages(): void
    {
        $admin = User::factory()->administrator()->create();
        Customer::factory()->count(16)->create();

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('page-btn active')
            ->assertDontSee('dark:bg-gray-800');
    }
}
