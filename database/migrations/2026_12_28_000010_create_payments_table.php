<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30)->default('razorpay');
            $table->string('razorpay_order_id')->index();
            $table->string('razorpay_payment_id')->nullable()->unique();
            $table->string('status', 30)->default('created'); // created | authorized | captured | failed | refunded
            $table->unsignedInteger('amount_paise');
            $table->string('method', 30)->nullable(); // upi | card | netbanking | wallet
            $table->boolean('signature_verified')->default(false);
            $table->json('raw_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
