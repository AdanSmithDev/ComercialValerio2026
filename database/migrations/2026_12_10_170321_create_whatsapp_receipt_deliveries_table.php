<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_whatsapp_deliveries', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->noActionOnDelete();
            $table->foreignId('requested_by')->constrained('users')->noActionOnDelete();
            $table->text('recipient');
            $table->char('recipient_key', 64);
            $table->string('provider', 16);
            $table->string('status', 16);
            $table->uuid('dispatch_key');
            $table->unsignedInteger('attempts')->default(0);
            $table->string('provider_message_id')->nullable();
            $table->string('error_code', 40)->nullable();
            $table->timestamp('consented_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['transaction_id', 'provider', 'recipient_key'], 'receipt_whatsapp_recipient_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_whatsapp_deliveries');
    }
};
