<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xkar_store_shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('estimate', 120)->nullable();
            $table->unsignedBigInteger('fee');
            $table->boolean('active')->default(false);
        });
        Schema::table('xkar_store_orders', function (Blueprint $table) {
            $table->string('shipping_method', 120)->nullable();
            $table->string('tracking_carrier', 120)->nullable();
            $table->string('tracking_number', 120)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->text('pickup_instructions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('xkar_store_orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_method', 'tracking_carrier', 'tracking_number', 'shipped_at', 'pickup_instructions']);
        });
        Schema::dropIfExists('xkar_store_shipping_methods');
    }
};
