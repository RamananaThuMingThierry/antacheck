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
        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')
                ->constrained('subscriptions')
                ->restrictOnDelete();

            $table->foreignId('module_id')
                ->nullable()
                ->constrained('modules')
                ->restrictOnDelete();

            // Identification
            $table->string('item_type', 30);

            $table->string('code', 100);

            $table->string('name', 150);

            $table->text('description')->nullable();

            // Tarification
            $table->unsignedInteger('quantity')
                ->default(1);

            $table->decimal('unit_price', 15, 2)
                ->default(0);

            $table->decimal('total_amount', 15, 2)
                ->default(0);

            // Configuration
            $table->boolean('is_included')
                ->default(false);

            $table->boolean('is_active')
                ->default(true);

            $table->json('configuration')->nullable();

            // Période de validité
            $table->timestamp('started_at')->nullable();

            $table->timestamp('ended_at')->nullable();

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

            // Index
            $table->index([
                'subscription_id',
                'is_active',
            ]);

            $table->index([
                'subscription_id',
                'item_type',
            ]);

            $table->index([
                'subscription_id',
                'code',
            ]);

            $table->index([
                'module_id',
                'is_active',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_items');
    }
};
