<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->unsignedInteger('display_order')->default(100);
            $table->text('project_url')->nullable();
            $table->text('screenshot_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
            $table->dropColumn(['parent_id', 'display_order', 'project_url', 'screenshot_url']);
        });
    }
};
