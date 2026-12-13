<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('xkar_cms_activity', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entry_id')->index();
            $table->string('kind', 20);
            $table->string('title', 160);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor');
            $table->string('action', 40);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->string('schedule_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('xkar_cms_entries', function (Blueprint $table) {
            $table->dropColumn('schedule_error');
        });
        Schema::dropIfExists('xkar_cms_activity');
    }
};
