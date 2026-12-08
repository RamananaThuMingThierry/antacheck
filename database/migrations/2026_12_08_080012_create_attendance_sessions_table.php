<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('employee_id')
                ->constrained('employees');

            $table->foreignId('site_id')
                ->nullable()
                ->constrained('sites')
                ->nullOnDelete();

            $table->foreignId('work_schedule_id')
                ->nullable()
                ->constrained('work_schedules');

            $table->foreignId('attendance_policy_id')
                ->nullable()
                ->constrained('attendance_policies');

            $table->date('work_date');

            $table->timestamp('scheduled_start_at')->nullable();
            $table->timestamp('scheduled_end_at')->nullable();

            $table->timestamp('clock_in_at')->nullable();
            $table->timestamp('clock_out_at')->nullable();

            $table->unsignedInteger('expected_work_minutes')->default(0);
            $table->unsignedInteger('presence_minutes')->default(0);
            $table->unsignedInteger('break_minutes')->default(0);
            $table->unsignedInteger('worked_minutes')->default(0);

            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_departure_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);

            // OPEN, ON_BREAK, CLOSED, INCOMPLETE, CANCELLED
            $table->string('status', 30)->default('OPEN');

            // Copie des règles applicables au moment du pointage
            $table->json('policy_snapshot')->nullable();

            $table->timestamps();

            $table->index([
                'organization_id',
                'work_date',
                'status',
            ], 'attendance_session_date_index');

            $table->index(['employee_id', 'work_date']);
            $table->index(['employee_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_sessions');
    }
};
