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
        Schema::create('attendance_corrections', function (Blueprint $table) {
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

            $table->foreignId('replacement_event_id')
                ->nullable()
                ->constrained('attendance_events');

            $table->date('work_date');

            // ADD_EVENT, UPDATE_EVENT, CANCEL_EVENT
            $table->string('type', 30);

            $table->json('original_data')->nullable();
            $table->json('requested_data');

            $table->text('reason');

            // PENDING, APPROVED, REJECTED, CANCELLED
            $table->string('status', 30)->default('PENDING');

            $table->foreignId('requested_by')
                ->constrained('users');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();

            $table->timestamps();

            $table->index([
                'organization_id',
                'status',
                'work_date',
            ], 'attendance_correction_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
    }
};
