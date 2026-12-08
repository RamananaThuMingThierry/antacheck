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
        Schema::create('employee_work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('employee_id')
                ->constrained('employees');

            $table->foreignId('work_schedule_id')
                ->constrained('work_schedules');

            $table->date('effective_from');
            $table->date('effective_until')->nullable();

            // Point de départ du cycle de rotation
            $table->date('rotation_start_date')->nullable();

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('reason')->nullable();

            $table->timestamps();

            $table->index([
                'organization_id',
                'employee_id',
                'effective_from',
            ], 'employee_schedule_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_work_schedules');
    }
};
