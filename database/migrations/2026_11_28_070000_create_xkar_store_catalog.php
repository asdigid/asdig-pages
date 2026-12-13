<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xkar_store_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
        });
        Schema::create('xkar_store_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('xkar_store_categories')->restrictOnDelete();
            $table->string('title', 160);
            $table->string('slug', 160)->unique();
            $table->text('description');
            $table->text('specifications')->nullable();
            $table->json('photos')->nullable();
            $table->unsignedBigInteger('price_idr')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->index(['published', 'category_id']);
        });
        Schema::create('xkar_store_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('xkar_store_products')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('email', 254);
            $table->unsignedInteger('quantity');
            $table->string('message', 2000)->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xkar_store_quotes');
        Schema::dropIfExists('xkar_store_products');
        Schema::dropIfExists('xkar_store_categories');
    }
};
