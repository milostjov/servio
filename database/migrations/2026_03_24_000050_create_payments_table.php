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
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32)->default('ips');
            $table->string('type', 32)->default('qr');
            $table->string('status', 32)->default('pending')->index();
            $table->string('reference')->unique();
            $table->string('payment_code', 8)->default('289');
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3)->default('RSD');
            $table->string('purpose');
            $table->string('recipient_name');
            $table->string('recipient_account', 64);
            $table->string('debtor_name')->nullable();
            $table->text('ips_payload');
            $table->string('qr_image_path')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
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
