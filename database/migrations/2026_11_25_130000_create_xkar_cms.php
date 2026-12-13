<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('xkar_cms_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->string('slug', 120);
            $table->string('title', 160);
            $table->text('summary')->nullable();
            $table->text('body');
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->unique(['kind', 'slug']);
        });

        Schema::create('xkar_cms_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xkar_cms_settings');
        Schema::dropIfExists('xkar_cms_entries');
    }
};
