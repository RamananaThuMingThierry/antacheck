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
        Schema::create('organization_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('module_id')
                ->constrained('modules')
                ->restrictOnDelete();

            $table->boolean('is_enabled')
                ->default(false);

            // Cycle d'activation
            $table->timestamp('activated_at')
                ->nullable();

            $table->timestamp('expires_at')
                ->nullable();

            $table->timestamp('disabled_at')
                ->nullable();

            $table->text('disabled_reason')
                ->nullable();

            // Traçabilité
            $table->foreignId('activated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('disabled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Un seul module par entreprise
            $table->unique([
                'organization_id',
                'module_id',
            ]);

            $table->index([
                'organization_id',
                'is_enabled',
            ]);

            $table->index([
                'is_enabled',
                'expires_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organization_modules');
    }
};
