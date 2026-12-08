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
        Schema::create('attendance_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();

            // Tolérances en minutes
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(0);
            $table->unsignedSmallInteger('early_departure_tolerance_minutes')->default(0);
            $table->unsignedSmallInteger('overtime_threshold_minutes')->default(0);

            // Règles de pointage
            $table->boolean('allow_early_clock_in')->default(true);
            $table->boolean('allow_late_clock_out')->default(true);
            $table->boolean('allow_manual_clocking')->default(false);
            $table->boolean('allow_multiple_sessions')->default(false);

            // Pauses
            $table->boolean('break_required')->default(false);
            $table->boolean('deduct_break_duration')->default(true);

            // Heures supplémentaires
            $table->boolean('overtime_enabled')->default(false);
            $table->boolean('overtime_requires_approval')->default(true);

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
        Schema::dropIfExists('attendance_policies');
    }
};
