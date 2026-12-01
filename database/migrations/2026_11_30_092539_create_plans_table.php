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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();

            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();

            // Limites de l'offre
            $table->unsignedInteger('max_employees')->nullable();
            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('max_sites')->nullable();
            $table->unsignedInteger('max_devices')->nullable();
            $table->unsignedInteger('max_cooperatives')->nullable();
            $table->unsignedInteger('max_counters')->nullable();

            // Période d'essai
            $table->unsignedInteger('trial_days')->default(0);

            // Configuration commerciale
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            // Traçabilité
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index([
                'is_active',
                'is_public',
                'sort_order',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
