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
        Schema::create('employee_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->foreignId('employee_id')
                ->constrained('employees');

            $table->foreignId('badge_id')
                ->constrained('badges');

            $table->timestamp('assigned_at');
            $table->timestamp('revoked_at')->nullable();

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('revoked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('revocation_reason')->nullable();

            $table->timestamps();

            $table->index(['employee_id', 'revoked_at']);
            $table->index(['badge_id', 'revoked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_badges');
    }
};
