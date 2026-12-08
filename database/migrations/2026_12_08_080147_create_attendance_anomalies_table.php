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
        Schema::create('attendance_anomalies', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('employee_id')
                ->constrained('employees');

            $table->foreignId('attendance_session_id')
                ->nullable()
                ->constrained('attendance_sessions');

            $table->foreignId('attendance_event_id')
                ->nullable()
                ->constrained('attendance_events');

            $table->date('work_date');

            $table->string('type', 50);

            // LOW, MEDIUM, HIGH
            $table->string('severity', 20)->default('MEDIUM');

            // PENDING, RESOLVED, DISMISSED
            $table->string('status', 30)->default('PENDING');

            $table->text('description')->nullable();

            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();

            $table->timestamps();

            $table->index([
                'organization_id',
                'status',
                'work_date',
            ], 'attendance_anomaly_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_anomalies');
    }
};
