<?php

namespace App\Support;

class Media
{
    /** URL publik untuk file di disk public (storage/app/public). */
    public static function url(?string $path): ?string
    {
        return $path ? asset('storage/' . ltrim($path, '/')) : null;
    }
}
