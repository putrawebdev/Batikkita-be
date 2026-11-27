<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutorials', function (Blueprint $table) {
            $table->id();
            $table->string('title')->index();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('category')->index();
            $table->string('cover_image')->nullable();
            $table->string('video_url')->nullable();
            $table->unsignedSmallInteger('duration')->default(30); // menit
            $table->enum('difficulty', ['pemula', 'menengah', 'mahir'])->default('pemula')->index();
            $table->json('tools')->nullable();
            $table->json('materials')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorials');
    }
};
