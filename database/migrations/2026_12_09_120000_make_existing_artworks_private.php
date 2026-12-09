<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('artworks')) {
            return;
        }

        DB::table('artworks')->update([
            'is_public' => false,
            'is_hidden' => false,
        ]);
    }

    public function down(): void
    {
        // Publikasi kembali tidak dapat dipulihkan secara aman setelah fitur dihapus.
    }
};
