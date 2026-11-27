<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coloring_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motif_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->index();
            $table->text('description')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('svg_path');
            $table->string('preview_image')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coloring_templates');
    }
};
