<?php

namespace App\Support;

use DOMDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Validasi template SVG untuk Coloring Studio.
 * SVG akan disisipkan ke halaman, jadi konten yang berpotensi menjalankan kode ditolak (bukan diperbaiki diam-diam).
 */
class SvgValidator
{
    private const MAX_BYTES = 1024 * 1024; // 1 MB
    private const MIN_REGIONS = 3;
    private const SHAPES = ['path', 'rect', 'circle', 'ellipse', 'polygon', 'polyline'];
    private const FORBIDDEN = [
        'script', 'foreignobject', 'iframe', 'object', 'embed', 'image', 'audio', 'video',
        'a', 'animate', 'animatemotion', 'animatetransform', 'set', 'use', 'style',
    ];

    /** @return array{content: string, regions: int} */
    public static function validate(UploadedFile $file): array
    {
        if (strtolower($file->getClientOriginalExtension()) !== 'svg') {
            self::fail('File harus berformat .svg.');
        }

        $content = @file_get_contents($file->getRealPath());
        if ($content === false || $content === '') {
            self::fail('File tidak dapat dibaca.');
        }

        return self::validateContent($content);
    }

    /** @return array{content: string, regions: int} */
    public static function validateContent(string $content): array
    {
        if (strlen($content) > self::MAX_BYTES) {
            self::fail('Ukuran SVG maksimal 1 MB.');
        }
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $content)) {
            self::fail('SVG tidak boleh memuat DOCTYPE atau ENTITY.');
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = $dom->loadXML($content, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $loaded ? $dom->documentElement : null;
        if (! $root || $root->localName !== 'svg') {
            self::fail('Isi file bukan SVG yang valid.');
        }
        if ($root->namespaceURI !== 'http://www.w3.org/2000/svg') {
            self::fail('Elemen svg harus memakai xmlns="http://www.w3.org/2000/svg".');
        }
        if (! $root->hasAttribute('viewBox')) {
            self::fail('SVG harus memiliki atribut viewBox agar bisa di-zoom dan diskalakan.');
        }

        $ids = [];
        $regions = 0;

        foreach ($dom->getElementsByTagName('*') as $el) {
            $tag = strtolower($el->localName);

            if (in_array($tag, self::FORBIDDEN, true)) {
                self::fail("Elemen <{$tag}> tidak diizinkan.");
            }

            foreach ($el->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $value = $attr->value;

                if (str_starts_with($name, 'on')) {
                    self::fail("Atribut {$name} tidak diizinkan.");
                }
                if ($attr->localName === 'href' && ! str_starts_with(trim($value), '#')) {
                    self::fail('Referensi eksternal tidak diizinkan.');
                }
                if (preg_match('/javascript:|expression\s*\(/i', $value)) {
                    self::fail('Konten skrip tidak diizinkan.');
                }
                if (preg_match_all('/url\(\s*([^)]*)\)/i', $value, $m)) {
                    foreach ($m[1] as $target) {
                        if (! str_starts_with(trim($target, " \t\n\r\"'"), '#')) {
                            self::fail('Referensi url() eksternal tidak diizinkan.');
                        }
                    }
                }
            }

            if ($el->hasAttribute('id')) {
                $id = $el->getAttribute('id');
                if (isset($ids[$id])) {
                    self::fail("ID ganda ditemukan: {$id}. Setiap area harus punya ID unik.");
                }
                $ids[$id] = true;

                if (in_array($tag, self::SHAPES, true) && preg_match('/^region-\d+$/', $id)) {
                    $regions++;
                }
            }
        }

        if ($regions < self::MIN_REGIONS) {
            self::fail('SVG minimal memiliki ' . self::MIN_REGIONS . ' area berwarna dengan id region-N, contoh: id="region-1".');
        }

        return ['content' => $content, 'regions' => $regions];
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['svg' => $message]);
    }
}
