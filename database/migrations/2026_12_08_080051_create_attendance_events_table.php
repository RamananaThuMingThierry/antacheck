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
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('employee_id')
                ->constrained('employees');

            $table->foreignId('attendance_session_id')
                ->nullable()
                ->constrained('attendance_sessions');

            $table->foreignId('attendance_device_id')
                ->nullable()
                ->constrained('attendance_devices');

            $table->foreignId('badge_id')
                ->nullable()
                ->constrained('badges');

            // Identifiant généré par Flutter
            $table->uuid('client_event_id')->unique();

            // CLOCK_IN, BREAK_START, BREAK_END, CLOCK_OUT
            $table->string('event_type', 30);

            // NFC, QR_CODE, MANUAL
            $table->string('method', 30);

            // ONLINE, OFFLINE, WEB
            $table->string('source', 30);

            // ACCEPTED, REJECTED, PENDING
            $table->string('status', 30)->default('PENDING');

            $table->timestamp('occurred_at');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('rejection_reason')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index([
                'organization_id',
                'occurred_at',
            ]);

            $table->index([
                'employee_id',
                'occurred_at',
            ]);

            $table->index([
                'attendance_session_id',
                'event_type',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_events');
    }
};
