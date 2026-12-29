<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone');
            $table->text('shipping_address');
            $table->string('city');
            $table->string('state');
            $table->string('pincode', 20);
            $table->string('country', 10)->default('IN');
            $table->unsignedInteger('subtotal_paise');
            $table->unsignedInteger('shipping_paise')->default(0);
            $table->unsignedInteger('total_paise');
            $table->string('currency', 10)->default('INR');
            $table->string('status', 30)->default('pending'); // pending | paid | crafting | shipped | delivered | cancelled | refunded
            $table->string('razorpay_order_id')->nullable()->unique();
            $table->string('tracking_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
