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
        Schema::create('attendance_daily_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('employee_id')
                ->constrained('employees');

            $table->date('work_date');

            $table->timestamp('first_clock_in_at')->nullable();
            $table->timestamp('last_clock_out_at')->nullable();

            $table->unsignedSmallInteger('sessions_count')->default(0);
            $table->unsignedSmallInteger('events_count')->default(0);

            $table->unsignedInteger('expected_work_minutes')->default(0);
            $table->unsignedInteger('presence_minutes')->default(0);
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->unsignedInteger('break_minutes')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->unsignedInteger('early_departure_minutes')->default(0);

            $table->unsignedSmallInteger('anomalies_count')->default(0);

            // PRESENT, ABSENT, LEAVE, SICK, MISSION,
            // REST_DAY, HOLIDAY, INCOMPLETE
            $table->string('status', 30);

            $table->boolean('is_validated')->default(false);

            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('validated_at')->nullable();
            $table->timestamp('calculated_at')->nullable();

            $table->timestamps();

            $table->unique(['employee_id', 'work_date']);

            $table->index([
                'organization_id',
                'work_date',
                'status',
            ], 'attendance_summary_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_daily_summaries');
    }
};
