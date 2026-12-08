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
        Schema::create('device_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_device_id')
                ->constrained('attendance_devices')
                ->cascadeOnDelete();

            $table->foreignId('organization_service_id')
                ->constrained('organization_services');

            $table->boolean('is_active')->default(true);

            $table->json('settings')->nullable();

            $table->timestamps();

            $table->unique([
                'attendance_device_id',
                'organization_service_id',
            ], 'device_service_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_services');
    }
};
