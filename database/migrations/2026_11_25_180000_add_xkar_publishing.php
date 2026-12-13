<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->string('body_format', 16)->default('plain');
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 160)->nullable();
            $table->string('cover_path', 100)->nullable();
        });
        Schema::create('xkar_cms_media', function (Blueprint $table) {
            $table->id();
            $table->string('path', 100)->unique();
            $table->string('name');
            $table->string('alt', 255)->default('');
            $table->timestamps();
        });
        Schema::create('xkar_cms_revisions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entry_id')->index();
            $table->string('editor');
            $table->longText('snapshot');
            $table->timestamp('created_at');
        });
        Schema::create('xkar_cms_redirects', function (Blueprint $table) {
            $table->string('path', 255)->primary();
            $table->unsignedBigInteger('entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xkar_cms_redirects');
        Schema::dropIfExists('xkar_cms_revisions');
        Schema::dropIfExists('xkar_cms_media');
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dropColumn(['body_format', 'seo_title', 'seo_description', 'cover_path']);
        });
    }
};
