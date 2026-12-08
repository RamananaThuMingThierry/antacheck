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
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('attendance_policy_id')
                ->nullable()
                ->constrained('attendance_policies')
                ->nullOnDelete();

            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();

            // FIXED, FLEXIBLE, ROTATING
            $table->string('type', 30)->default('FIXED');

            $table->string('timezone')
                ->default('Indian/Antananarivo');

            $table->unsignedInteger('weekly_work_minutes')->nullable();

            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};
