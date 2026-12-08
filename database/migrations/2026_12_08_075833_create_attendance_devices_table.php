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
        Schema::create('attendance_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('site_id')
                ->nullable()
                ->constrained('sites')
                ->nullOnDelete();

            $table->string('name');
            $table->string('code');

            $table->string('device_identifier')->unique();
            $table->string('serial_number')->nullable();

            // TPE, TABLET, SMARTPHONE
            $table->string('type', 30);

            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();

            $table->string('os_version')->nullable();
            $table->string('app_version')->nullable();

            $table->boolean('supports_nfc')->default(false);
            $table->boolean('supports_qr')->default(false);
            $table->boolean('offline_enabled')->default(false);

            // PENDING, ACTIVE, BLOCKED, INACTIVE
            $table->string('status', 30)->default('PENDING');

            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamp('activated_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_devices');
    }
};
