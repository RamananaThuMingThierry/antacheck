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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            // ==========================================
            // 1. RELATIONS ORGANISATIONNELLES
            // ==========================================

            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('site_id')
                ->constrained('sites')
                ->restrictOnDelete();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->foreignId('position_id')
                ->constrained('positions')
                ->restrictOnDelete();

            // Compte utilisateur facultatif
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Supérieur hiérarchique
            $table->foreignId('manager_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();

            // ==========================================
            // 2. INFORMATIONS PERSONNELLES
            // ==========================================

            $table->string('cardnumber', 50);

            $table->string('first_name', 150);
            $table->string('last_name', 150);

            $table->string('gender', 20)->nullable();

            $table->date('birth_date')->nullable();
            $table->string('birth_place', 150)->nullable();

            $table->char('nationality', 2)->nullable();

            // Carte d'identité nationale
            $table->string('cin', 50)->nullable();
            $table->date('cin_issued_at')->nullable();

            $table->string('cin_issued_place', 150)
                ->nullable();

            $table->string('photo')->nullable();

            // ==========================================
            // 3. COORDONNÉES
            // ==========================================

            $table->string('email')->nullable();
            $table->string('personal_email')->nullable();

            $table->string('phone', 30)->nullable();
            $table->string('secondary_phone', 30)->nullable();

            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('region', 100)->nullable();

            $table->char('country', 2)->default('MG');

            // ==========================================
            // 4. INFORMATIONS PROFESSIONNELLES
            // ==========================================

            $table->date('hired_at');

            $table->date('terminated_at')->nullable();
            $table->text('termination_reason')->nullable();

            $table->string('status', 30)->default('active');

            $table->text('notes')->nullable();

            // ==========================================
            // 5. TRAÇABILITÉ
            // ==========================================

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

            // ==========================================
            // 6. CONTRAINTES
            // ==========================================

            $table->unique([
                'organization_id',
                'cardnumber',
            ], 'employees_org_cardnumber_unique');

            $table->unique([
                'organization_id',
                'user_id',
            ], 'employees_org_user_unique');

            // ==========================================
            // 7. INDEX
            // ==========================================

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'last_name']);
            $table->index(['organization_id', 'hired_at']);

            $table->index(['site_id', 'status']);
            $table->index(['department_id', 'status']);
            $table->index(['position_id', 'status']);
            $table->index(['manager_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
