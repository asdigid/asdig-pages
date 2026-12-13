<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('xkar_story_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('xkar_cms_entries')->cascadeOnDelete();
            $table->string('name', 80);
            $table->text('body');
            $table->string('status', 12)->default('pending')->index();
            $table->timestamps();
            $table->index(['entry_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xkar_story_comments');
    }
};
