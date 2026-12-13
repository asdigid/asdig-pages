<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xkar_education_entries', function (Blueprint $table) {
            $table->id();
            $table->string('section', 20);
            $table->string('title', 160);
            $table->text('description');
            $table->string('category', 30)->nullable();
            $table->string('group_name', 120)->nullable();
            $table->string('location', 160)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->index(['section', 'published']);
        });
        Schema::create('xkar_education_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('xkar_education_entries')->restrictOnDelete();
            $table->string('title', 160);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('capacity');
            $table->boolean('open')->default(false);
            $table->timestamps();
        });
        Schema::create('xkar_education_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('xkar_education_batches')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('email', 254);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['batch_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xkar_education_enrollments');
        Schema::dropIfExists('xkar_education_batches');
        Schema::dropIfExists('xkar_education_entries');
    }
};
