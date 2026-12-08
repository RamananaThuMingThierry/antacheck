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
        Schema::create('work_schedule_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_day_id')
                ->constrained('work_schedule_days')
                ->cascadeOnDelete();

            $table->string('name');

            // FIXED, FLEXIBLE
            $table->string('type', 20)->default('FIXED');

            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->boolean('ends_next_day')->default(false);

            $table->unsignedSmallInteger('duration_minutes');

            $table->boolean('is_paid')->default(false);
            $table->boolean('is_mandatory')->default(true);

            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_schedule_breaks');
    }
};
