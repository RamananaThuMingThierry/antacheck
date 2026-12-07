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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
    
            // Relations
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->restrictOnDelete();

            $table->foreignId('payment_method_id')
                ->constrained('payment_methods')
                ->restrictOnDelete();

            // Références du paiement
            $table->string('reference', 50)->unique();
            $table->string('external_reference', 150)->nullable();
            $table->string('payment_method_name', 150);

            // Informations financières
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('MGA');

            // Statut
            $table->string('status', 30)->default('pending');

            // Informations du payeur
            $table->string('payer_name', 150)->nullable();
            $table->string('payer_phone', 30)->nullable();

            // Justificatif
            $table->string('proof_path')->nullable();

            // Date effective du paiement
            $table->timestamp('paid_at')->nullable();

            // Vérification du paiement
            $table->timestamp('verified_at')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Rejet du paiement
            $table->timestamp('rejected_at')->nullable();

            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('rejection_reason')->nullable();

            // Annulation du paiement
            $table->timestamp('cancelled_at')->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('cancellation_reason')->nullable();

            // Utilisateur ayant enregistré le paiement
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Informations complémentaires
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();

            // Protection contre les doublons
            $table->string('idempotency_key', 150)
                ->nullable()
                ->unique();

            $table->timestamps();

            // Index
            $table->index(['organization_id', 'status']);
            $table->index(['invoice_id', 'status']);
            $table->index(['payment_method_id', 'status']);
            $table->index(['status', 'paid_at']);

            $table->index(
                ['payment_method_id', 'external_reference'],
                'payments_external_reference_index'
            );

            $table->index('verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
