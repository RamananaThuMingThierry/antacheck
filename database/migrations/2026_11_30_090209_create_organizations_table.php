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
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->string('legal_name')->nullable();
            $table->string('slug')->unique();

            $table->string('type', 30)
                ->default('CUSTOMER');

            $table->string('logo')->nullable();

            $table->string('nif', 50)->nullable();
            $table->string('stat', 50)->nullable();
            $table->string('rcs', 50)->nullable();

            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('secondary_phone', 30)->nullable();

            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 2)->default('MG');

            $table->string('website')->nullable();

            $table->string('timezone')
                ->default('Indian/Antananarivo');

            $table->string('currency', 3)->default('MGA');

            $table->string('status', 30)
                ->default('PENDING');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
