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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            // Relations
            $table->foreignId('organization_id')
                ->constrained('organizations')
                ->restrictOnDelete();

            $table->foreignId('subscription_id')
                ->constrained('subscriptions')
                ->restrictOnDelete();

            // Identification
            $table->string('invoice_number', 50)
                ->nullable()
                ->unique();

            $table->string('invoice_type', 30)
                ->default('subscription');

            // Snapshot des informations du client
            $table->string('billing_name', 150);
            $table->text('billing_address')->nullable();
            $table->string('billing_email')->nullable();
            $table->string('billing_phone', 30)->nullable();
            $table->string('billing_nif', 50)->nullable();
            $table->string('billing_stat', 50)->nullable();
            $table->string('billing_rcs', 50)->nullable();

            // Informations contractuelles de l'émetteur
            $table->json('issuer_snapshot')->nullable();

            // Informations financières
            $table->char('currency', 3)->default('MGA');

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);

            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('remaining_amount', 15, 2)->default(0);

            // Statut
            $table->string('status', 30)->default('draft');

            // Période facturée
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();

            // Dates
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Annulation
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            // Documents
            $table->string('pdf_path')->nullable();
            $table->text('notes')->nullable();

            // Prévention des factures en double
            $table->string('idempotency_key', 150)
                ->nullable()
                ->unique();

            // Traçabilité
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Index
            $table->index([
                'organization_id',
                'status',
            ]);

            $table->index([
                'subscription_id',
                'period_start',
                'period_end',
            ], 'invoices_subscription_period_index');

            $table->index([
                'status',
                'due_at',
            ]);

            $table->index('issued_at');
            $table->index('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
