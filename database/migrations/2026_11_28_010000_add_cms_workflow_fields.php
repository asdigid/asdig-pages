<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dateTime('scheduled_at')->nullable()->index();
            $table->foreignId('scheduled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('deleted_at')->nullable()->index();
        });
        Schema::table('xkar_cms_media', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('xkar_cms_media', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('scheduled_by');
            $table->dropIndex(['scheduled_at']);
            $table->dropIndex(['deleted_at']);
            $table->dropColumn(['scheduled_at', 'deleted_at']);
        });
    }
};
