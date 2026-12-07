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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            
            // Entreprise
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            // Site
            $table->foreignId('site_id')
                ->constrained('sites')
                ->restrictOnDelete();

            // Hiérarchie des départements
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            // Informations générales
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();

            // Contacts
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();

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
                'code'
            ], 'departments_org_site_code_unique');

            // Index
            $table->index(['organization_id', 'status']);
            $table->index(['site_id', 'status']);
            $table->index(['parent_id', 'status']);
            $table->index(['site_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
