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
        Schema::create('work_schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_schedule_id')
                ->constrained('work_schedules')
                ->cascadeOnDelete();

            // ISO : 1 = lundi, 7 = dimanche
            $table->unsignedTinyInteger('day_of_week');

            // Pour les horaires tournants
            $table->unsignedSmallInteger('week_number')->default(1);

            $table->boolean('is_working_day')->default(true);

            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            // Horaire se terminant le lendemain
            $table->boolean('ends_next_day')->default(false);

            $table->unsignedSmallInteger('expected_work_minutes')->default(0);

            // Horaires flexibles
            $table->time('flexible_start_from')->nullable();
            $table->time('flexible_start_until')->nullable();

            $table->timestamps();

            $table->unique([
                'work_schedule_id',
                'week_number',
                'day_of_week',
            ], 'work_schedule_day_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_schedule_days');
    }
};
