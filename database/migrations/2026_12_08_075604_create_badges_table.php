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
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')
                ->constrained('organizations');

            $table->string('card_number')->nullable();
            $table->string('nfc_uid')->nullable();
            $table->string('qr_token_hash', 64)->nullable();

            // NFC, QR_CODE, HYBRID
            $table->string('type', 30);

            // AVAILABLE, ASSIGNED, LOST, BLOCKED, EXPIRED
            $table->string('status', 30)->default('AVAILABLE');

            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('blocked_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'card_number']);
            $table->unique(['organization_id', 'nfc_uid']);
            $table->unique('qr_token_hash');

            $table->index(['organization_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
