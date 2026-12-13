<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xkar_store_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('xkar_store_products')->restrictOnDelete();
            $table->string('sku', 80)->unique();
            $table->string('name', 120);
            $table->unsignedBigInteger('price');
            $table->unsignedInteger('stock');
            $table->boolean('active')->default(false);
        });
        Schema::create('xkar_store_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->string('name', 120);
            $table->string('email', 254);
            $table->string('delivery', 20);
            $table->text('address')->nullable();
            $table->unsignedBigInteger('shipping');
            $table->unsignedBigInteger('total');
            $table->text('payment_instructions');
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
        Schema::create('xkar_store_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('xkar_store_orders')->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('xkar_store_variants')->restrictOnDelete();
            $table->string('description', 285);
            $table->string('sku', 80);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xkar_store_order_items');
        Schema::dropIfExists('xkar_store_orders');
        Schema::dropIfExists('xkar_store_variants');
    }
};
