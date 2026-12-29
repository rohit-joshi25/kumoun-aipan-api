<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->default('contact'); // product | custom_order | contact
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('contact');
            $table->string('product_type')->nullable();
            $table->string('preferred_size')->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->string('subject')->nullable();
            $table->text('customisation_notes')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 30)->default('new'); // new | contacted | confirmed | completed | archived
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
