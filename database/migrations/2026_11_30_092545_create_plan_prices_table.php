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
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            $table->string('billing_cycle', 20);

            $table->decimal('amount', 15, 2);

            $table->char('currency', 3)->default('MGA');

            // Période de validité du tarif
            $table->timestamp('effective_from');

            $table->timestamp('effective_until')
                ->nullable();

            $table->boolean('is_active')->default(true);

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

            $table->unique([
                'plan_id',
                'billing_cycle',
                'currency',
                'effective_from',
            ], 'plan_prices_version_unique');

            $table->index([
                'plan_id',
                'billing_cycle',
                'currency',
                'is_active',
                'effective_from',
            ], 'plan_prices_lookup_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_prices');
    }
};
