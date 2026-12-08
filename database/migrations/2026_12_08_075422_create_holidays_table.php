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
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('holiday_calendar_id')
                ->constrained('holiday_calendars')
                ->cascadeOnDelete();

            $table->string('name');

            $table->date('holiday_date');

            // NATIONAL, REGIONAL, COMPANY
            $table->string('type', 30)->default('NATIONAL');

            $table->boolean('is_paid')->default(true);
            $table->boolean('is_working_day')->default(false);

            $table->text('description')->nullable();

            $table->timestamps();

            $table->unique([
                'holiday_calendar_id',
                'holiday_date',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
