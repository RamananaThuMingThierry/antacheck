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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')
                ->constrained('modules')
                ->restrictOnDelete();

            $table->string('code', 100)->unique();
            $table->string('name', 150);

            $table->text('description')->nullable();
            $table->string('icon', 100)->nullable();

            // Applications autorisées
            $table->boolean('supports_web')
                ->default(true);

            $table->boolean('supports_mobile')
                ->default(false);

            // Configuration opérationnelle
            $table->boolean('requires_device')
                ->default(false);

            $table->json('identification_methods')
                ->nullable();

            $table->boolean('requires_approval')
                ->default(false);

            // Disponibilité
            $table->boolean('is_active')
                ->default(true);

            $table->unsignedInteger('sort_order')
                ->default(0);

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
                'module_id',
                'is_active',
                'sort_order',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
