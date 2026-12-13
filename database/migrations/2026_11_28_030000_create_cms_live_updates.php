<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('xkar_cms_live_updates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('entry_id')->index();
            $table->unsignedBigInteger('author_id');
            $table->string('state', 24);
            $table->string('base_version', 64);
            $table->longText('content');
            $table->text('review_note')->nullable();
            $table->dateTime('scheduled_at')->nullable()->index();
            $table->unsignedBigInteger('scheduled_by')->nullable();
            $table->longText('previous_content')->nullable();
            $table->string('applied_version', 64)->nullable();
            $table->string('schedule_error')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xkar_cms_live_updates');
    }
};
