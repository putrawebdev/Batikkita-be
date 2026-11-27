<?php

namespace App\Support;

use Illuminate\Support\Str;

class Slug
{
    /** Buat slug unik untuk model tertentu: batik-kawung, batik-kawung-2, dst. */
    public static function unique(string $modelClass, string $text, ?int $ignoreId = null): string
    {
        $base = Str::slug($text) ?: 'item';
        $slug = $base;
        $i = 2;

        while ($modelClass::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
