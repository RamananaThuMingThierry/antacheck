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
        Schema::create('positions', function (Blueprint $table) {
            $table->id();

            // Relations
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('site_id')
                ->constrained('sites')
                ->restrictOnDelete();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();

            // Informations générales
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();

            // Informations professionnelles
            $table->text('responsibilities')->nullable();
            $table->text('requirements')->nullable();

            $table->string('level', 30)->nullable();

            $table->boolean('is_managerial')->default(false);

            // Configuration
            $table->string('status', 30)->default('active');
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

            // Contraintes
            $table->unique([
                'organization_id',
                'site_id',
                'department_id',
                'code',
            ], 'positions_org_site_department_code_unique');

            // Index
            $table->index(['organization_id', 'status']);
            $table->index(['site_id', 'status']);
            $table->index(['department_id', 'status']);
            $table->index(['department_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};
