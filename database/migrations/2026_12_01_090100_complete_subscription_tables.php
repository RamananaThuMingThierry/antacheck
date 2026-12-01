<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            if (! Schema::hasColumn('subscriptions', 'organization_id')) $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            if (! Schema::hasColumn('subscriptions', 'plan_id')) $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            if (! Schema::hasColumn('subscriptions', 'plan_price_id')) $table->foreignId('plan_price_id')->nullable()->constrained('plan_prices')->restrictOnDelete();
            if (! Schema::hasColumn('subscriptions', 'reference')) $table->string('reference', 50)->unique();
            if (! Schema::hasColumn('subscriptions', 'plan_name')) $table->string('plan_name', 150);
            if (! Schema::hasColumn('subscriptions', 'billing_cycle')) $table->string('billing_cycle', 20);
            if (! Schema::hasColumn('subscriptions', 'currency')) $table->char('currency', 3)->default('MGA');
            if (! Schema::hasColumn('subscriptions', 'subtotal')) $table->decimal('subtotal', 15, 2)->default(0);
            if (! Schema::hasColumn('subscriptions', 'discount_amount')) $table->decimal('discount_amount', 15, 2)->default(0);
            if (! Schema::hasColumn('subscriptions', 'total_amount')) $table->decimal('total_amount', 15, 2)->default(0);
            if (! Schema::hasColumn('subscriptions', 'limits')) $table->json('limits')->nullable();
            if (! Schema::hasColumn('subscriptions', 'status')) $table->string('status', 30)->default('pending');
            if (! Schema::hasColumn('subscriptions', 'started_at')) $table->timestamp('started_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'trial_started_at')) $table->timestamp('trial_started_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'trial_ends_at')) $table->timestamp('trial_ends_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'current_period_start')) $table->timestamp('current_period_start')->nullable();
            if (! Schema::hasColumn('subscriptions', 'current_period_end')) $table->timestamp('current_period_end')->nullable();
            if (! Schema::hasColumn('subscriptions', 'next_billing_at')) $table->timestamp('next_billing_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'grace_period_ends_at')) $table->timestamp('grace_period_ends_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'auto_renew')) $table->boolean('auto_renew')->default(true);
            if (! Schema::hasColumn('subscriptions', 'cancel_at_period_end')) $table->boolean('cancel_at_period_end')->default(false);
            if (! Schema::hasColumn('subscriptions', 'suspended_at')) $table->timestamp('suspended_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'suspension_reason')) $table->text('suspension_reason')->nullable();
            if (! Schema::hasColumn('subscriptions', 'cancelled_at')) $table->timestamp('cancelled_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'cancellation_reason')) $table->text('cancellation_reason')->nullable();
            if (! Schema::hasColumn('subscriptions', 'ended_at')) $table->timestamp('ended_at')->nullable();
            if (! Schema::hasColumn('subscriptions', 'notes')) $table->text('notes')->nullable();
            if (! Schema::hasColumn('subscriptions', 'created_by')) $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('subscriptions', 'updated_by')) $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            if (! Schema::hasIndex('subscriptions', 'subscriptions_organization_id_status_index')) $table->index(['organization_id', 'status']);
            if (! Schema::hasIndex('subscriptions', 'subscriptions_status_next_billing_at_index')) $table->index(['status', 'next_billing_at']);
            if (! Schema::hasIndex('subscriptions', 'subscriptions_status_current_period_end_index')) $table->index(['status', 'current_period_end']);
            if (! Schema::hasIndex('subscriptions', 'subscriptions_status_trial_ends_at_index')) $table->index(['status', 'trial_ends_at']);
            if (! Schema::hasIndex('subscriptions', 'subscriptions_status_grace_period_ends_at_index')) $table->index(['status', 'grace_period_ends_at']);
        });

        Schema::table('subscription_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('subscription_items', 'subscription_id')) $table->foreignId('subscription_id')->constrained('subscriptions')->restrictOnDelete();
            if (! Schema::hasColumn('subscription_items', 'module_id')) $table->foreignId('module_id')->nullable()->constrained('modules')->restrictOnDelete();
            if (! Schema::hasColumn('subscription_items', 'item_type')) $table->string('item_type', 30);
            if (! Schema::hasColumn('subscription_items', 'code')) $table->string('code', 100);
            if (! Schema::hasColumn('subscription_items', 'name')) $table->string('name', 150);
            if (! Schema::hasColumn('subscription_items', 'description')) $table->text('description')->nullable();
            if (! Schema::hasColumn('subscription_items', 'quantity')) $table->unsignedInteger('quantity')->default(1);
            if (! Schema::hasColumn('subscription_items', 'unit_price')) $table->decimal('unit_price', 15, 2)->default(0);
            if (! Schema::hasColumn('subscription_items', 'total_amount')) $table->decimal('total_amount', 15, 2)->default(0);
            if (! Schema::hasColumn('subscription_items', 'is_included')) $table->boolean('is_included')->default(false);
            if (! Schema::hasColumn('subscription_items', 'is_active')) $table->boolean('is_active')->default(true);
            if (! Schema::hasColumn('subscription_items', 'configuration')) $table->json('configuration')->nullable();
            if (! Schema::hasColumn('subscription_items', 'started_at')) $table->timestamp('started_at')->nullable();
            if (! Schema::hasColumn('subscription_items', 'ended_at')) $table->timestamp('ended_at')->nullable();
            if (! Schema::hasColumn('subscription_items', 'created_by')) $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            if (! Schema::hasColumn('subscription_items', 'updated_by')) $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('subscription_items', function (Blueprint $table): void {
            if (! Schema::hasIndex('subscription_items', 'subscription_items_subscription_id_is_active_index')) $table->index(['subscription_id', 'is_active']);
            if (! Schema::hasIndex('subscription_items', 'subscription_items_subscription_id_item_type_index')) $table->index(['subscription_id', 'item_type']);
            if (! Schema::hasIndex('subscription_items', 'subscription_items_subscription_id_code_index')) $table->index(['subscription_id', 'code']);
            if (! Schema::hasIndex('subscription_items', 'subscription_items_module_id_is_active_index')) $table->index(['module_id', 'is_active']);
        });
    }

    public function down(): void
    {
        // Keep the compatibility columns so deployed subscription records are never dropped by rollback.
    }
};
