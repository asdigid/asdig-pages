<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('xkar_story_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
        });
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->foreignId('story_category_id')->nullable()->constrained('xkar_story_categories')->nullOnDelete();
            $table->boolean('featured')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('story_category_id');
            $table->dropColumn('featured');
        });
        Schema::dropIfExists('xkar_story_categories');
    }
};
