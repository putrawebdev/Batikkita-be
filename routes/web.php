<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/storage/{path}', function (string $path) {
    $disk = Storage::disk('public');

    if (str_starts_with($path, 'templates/') && str_ends_with($path, '.svg')) {
        $bundled = database_path('seeders/assets/templates/' . basename($path));
        if (is_file($bundled)) {
            return response()->file($bundled, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'no-cache, must-revalidate',
            ]);
        }
    }

    if ($disk->exists($path)) {
        return $disk->response($path);
    }

    abort(404);
})->where('path', '.*');
