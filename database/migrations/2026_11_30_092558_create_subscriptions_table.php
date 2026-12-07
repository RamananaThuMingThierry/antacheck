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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            // Relations
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            $table->foreignId('plan_price_id')
                ->nullable()
                ->constrained('plan_prices')
                ->restrictOnDelete();

            // Informations contractuelles
            $table->string('reference', 50)->unique();

            $table->string('plan_name', 150);

            $table->string('billing_cycle', 20);

            $table->char('currency', 3)->default('MGA');

            // Tarification
            $table->decimal('subtotal', 15, 2)
                ->default(0);

            $table->decimal('discount_amount', 15, 2)
                ->default(0);

            $table->decimal('total_amount', 15, 2)
                ->default(0);

            // Limites contractuelles
            $table->json('limits');

            // Statut
            $table->string('status', 30)
                ->default('pending');

            // Cycle de vie
            $table->timestamp('started_at')->nullable();

            // Période d'essai
            $table->timestamp('trial_started_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();

            // Période de facturation
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('next_billing_at')->nullable();

            // Délai de grâce
            $table->timestamp('grace_period_ends_at')->nullable();

            // Renouvellement
            $table->boolean('auto_renew')->default(true);

            $table->boolean('cancel_at_period_end')
                ->default(false);

            // Suspension
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();

            // Résiliation
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            // Fin définitive
            $table->timestamp('ended_at')->nullable();

            $table->text('notes')->nullable();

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
            // Optimisation des recherches
            $table->index([
                'organization_id',
                'status',
            ]);

            $table->index([
                'status',
                'next_billing_at',
            ]);

            $table->index([
                'status',
                'current_period_end',
            ]);

            $table->index([
                'status',
                'trial_ends_at',
            ]);

            $table->index([
                'status',
                'grace_period_ends_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
