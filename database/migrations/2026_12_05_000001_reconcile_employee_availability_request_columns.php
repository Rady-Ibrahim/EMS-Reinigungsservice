<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = 'employee_availability_requests';

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            if (! Schema::hasColumn($table, 'start_at')) {
                $blueprint->dateTime('start_at')->nullable();
            }

            if (! Schema::hasColumn($table, 'end_at')) {
                $blueprint->dateTime('end_at')->nullable();
            }

            if (! Schema::hasColumn($table, 'address')) {
                $blueprint->string('address', 255)->nullable();
            }

            if (! Schema::hasColumn($table, 'reviewed_by')) {
                $blueprint->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn($table, 'reviewed_at')) {
                $blueprint->timestamp('reviewed_at')->nullable();
            }

            if (! Schema::hasColumn($table, 'admin_note')) {
                $blueprint->text('admin_note')->nullable();
            }

            if (! Schema::hasColumn($table, 'employee_shift_id')) {
                $blueprint->foreignId('employee_shift_id')->nullable()->unique()
                    ->constrained('employee_shifts')->nullOnDelete();
            }
        });

        if (Schema::hasColumn($table, 'date')) {
            DB::table($table)
                ->whereNull('start_at')
                ->whereNotNull('date')
                ->select(['id', 'date'])
                ->orderBy('id')
                ->get()
                ->each(function (object $request): void {
                    $start = Carbon::parse($request->date)->startOfDay();
                    DB::table('employee_availability_requests')
                        ->where('id', $request->id)
                        ->update([
                            'start_at' => $start,
                            'end_at' => $start->copy()->addDay(),
                        ]);
                });
        }
    }

    public function down(): void
    {
        // Keep compatibility columns: this migration may have run against either
        // a legacy table or the already-complete schema from the original migration.
    }
};
