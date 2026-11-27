<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('coloring_templates')->nullOnDelete();
            $table->string('title')->index();
            $table->string('image_path')->nullable();
            $table->json('coloring_data')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->boolean('is_hidden')->default(false); // moderasi admin
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artworks');
    }
};
