<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $owner = DB::table('xkar_cms_settings')->where('key', 'admin_user_id')->value('value');
        if (($owner !== null && !DB::table('users')->where('id', $owner)->exists())
            || ($owner === null && DB::table('users')->exists())) {
            throw new RuntimeException('The first CMS administrator must exist before adding editorial roles.');
        }

        if (!Schema::hasTable('xkar_cms_owner_guard')) {
            Schema::create('xkar_cms_owner_guard', function (Blueprint $table) {
                $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            });
        }
        if ($owner !== null && !DB::table('xkar_cms_owner_guard')->exists()) {
            DB::table('xkar_cms_owner_guard')->insertOrIgnore(['user_id' => $owner]);
        }

        if (!Schema::hasTable('xkar_cms_roles')) {
            Schema::create('xkar_cms_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->string('system_key', 32)->nullable()->unique();
                $table->json('permissions');
            });
        }
        foreach (['administrator' => 0, 'publisher' => 3, 'editor' => 2, 'author' => 1] as $key => $level) {
            DB::table('xkar_cms_roles')->insertOrIgnore([
                'name' => ucfirst($key),
                'system_key' => $key,
                'permissions' => json_encode(array_fill_keys(['pages', 'stories', 'portfolio'], $level), JSON_THROW_ON_ERROR),
            ]);
        }

        if (!Schema::hasTable('xkar_cms_user_roles')) {
            Schema::create('xkar_cms_user_roles', function (Blueprint $table) {
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('xkar_cms_roles')->restrictOnDelete();
            });
        }
        if (!Schema::hasColumn('xkar_cms_entries', 'created_by')) {
            Schema::table('xkar_cms_entries', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
        if (!Schema::hasColumn('xkar_cms_entries', 'review_state')) {
            Schema::table('xkar_cms_entries', function (Blueprint $table) {
                $table->string('review_state', 16)->default('draft');
            });
        }
    }

    public function down(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('review_state');
        });
        Schema::dropIfExists('xkar_cms_user_roles');
        Schema::dropIfExists('xkar_cms_roles');
        Schema::dropIfExists('xkar_cms_owner_guard');
    }
};
