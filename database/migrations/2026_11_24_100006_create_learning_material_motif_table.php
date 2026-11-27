<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_material_motif', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('motif_id')->constrained()->cascadeOnDelete();
            $table->unique(['learning_material_id', 'motif_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_material_motif');
    }
};
