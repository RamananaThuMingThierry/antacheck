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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->restrictOnDelete();

            $table->foreignId('subscription_item_id')
                ->nullable()
                ->constrained('subscription_items')
                ->restrictOnDelete();

            $table->foreignId('module_id')
                ->nullable()
                ->constrained('modules')
                ->restrictOnDelete();

            // Informations de la prestation
            $table->string('item_type', 30);
            $table->string('code', 100);
            $table->string('name', 150);
            $table->text('description')->nullable();

            // Informations financières
            $table->unsignedInteger('quantity')->default(1);

            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);

            // Taxes
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);

            $table->decimal('total_amount', 15, 2)->default(0);

            // Période de facturation
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();

            // Informations complémentaires
            $table->json('metadata')->nullable();
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // Index
            $table->index(['invoice_id', 'sort_order']);
            $table->index(['invoice_id', 'item_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
