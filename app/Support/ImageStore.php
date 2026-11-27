<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImageStore
{
    private const PREFIX = 'data:image/png;base64,';
    private const MAX_BYTES = 3 * 1024 * 1024; // 3 MB

    /**
     * Simpan PNG dari data URL (hasil canvas.toDataURL) ke disk public.
     * Mengembalikan path relatif, atau melempar ValidationException jika tidak valid.
     */
    public static function storePng(string $dataUrl, string $dir): string
    {
        $fail = fn (string $msg) => throw ValidationException::withMessages(['image' => $msg]);

        if (! str_starts_with($dataUrl, self::PREFIX)) {
            $fail('Gambar harus berupa PNG dalam format data URL.');
        }

        $base64 = substr($dataUrl, strlen(self::PREFIX));

        // batasi sebelum decode: base64 ~ 4/3 ukuran asli
        if (strlen($base64) > (int) (self::MAX_BYTES * 4 / 3) + 16) {
            $fail('Ukuran gambar maksimal 3 MB.');
        }

        $binary = base64_decode($base64, true); // strict
        if ($binary === false || $binary === '') {
            $fail('Data gambar tidak valid.');
        }

        // Pastikan isinya benar-benar PNG, bukan sekadar diberi awalan PNG
        $info = @getimagesizefromstring($binary);
        if (! $info || $info[2] !== IMAGETYPE_PNG) {
            $fail('File bukan gambar PNG yang valid.');
        }

        $path = trim($dir, '/') . '/' . Str::uuid() . '.png';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
