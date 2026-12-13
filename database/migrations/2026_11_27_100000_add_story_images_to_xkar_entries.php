<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('xkar_cms_entries', 'story_images')) {
            Schema::table('xkar_cms_entries', function (Blueprint $table) {
                $table->json('story_images')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dropColumn('story_images');
        });
    }
};
