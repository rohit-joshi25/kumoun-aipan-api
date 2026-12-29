<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('slug')->unique();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('pricing_type', 20)->default('request'); // fixed | starting | request
            $table->unsignedInteger('price_inr')->nullable();
            $table->unsignedInteger('starting_price_inr')->nullable();
            $table->string('price_label')->nullable();
            $table->boolean('customisable')->default(true);
            $table->text('customisation_details')->nullable();
            $table->text('short_description');
            $table->longText('description');
            $table->string('dimensions')->nullable();
            $table->string('materials')->nullable();
            $table->boolean('featured')->default(false);
            $table->boolean('best_seller')->default(false);
            $table->string('motif')->default('traditional-chauk');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'featured']);
            $table->index(['category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
