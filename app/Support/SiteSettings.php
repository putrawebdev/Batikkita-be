<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Pengaturan website (branding & deskripsi). Hanya kunci di DEFAULTS yang dikenal;
 * kunci lain pada payload diabaikan.
 */
class SiteSettings
{
    public const DEFAULTS = [
        'site_name' => 'BatikKita',
        'site_tagline' => 'Discover · Learn · Create',
        'site_description' => 'Platform edukasi digital interaktif tentang batik Indonesia dengan fokus budaya Jawa Tengah.',
        'contact_email' => '',
        'instagram_url' => '',
        'youtube_url' => '',
        'facebook_url' => '',
        'tiktok_url' => '',
        'logo_path' => null,
    ];

    /** Kunci yang boleh diubah lewat form (logo punya endpoint sendiri). */
    public const EDITABLE = [
        'site_name', 'site_tagline', 'site_description', 'contact_email',
        'instagram_url', 'youtube_url', 'facebook_url', 'tiktok_url',
    ];

    public static function all(): array
    {
        $stored = Setting::pluck('value', 'key')->all();

        // nilai null di tabel = belum diatur -> pakai bawaan; '' = sengaja dikosongkan
        $stored = array_filter(
            array_intersect_key($stored, self::DEFAULTS),
            fn ($v) => $v !== null
        );

        return array_merge(self::DEFAULTS, $stored);
    }

    /** Bentuk untuk frontend (path logo diubah menjadi URL). */
    public static function present(): array
    {
        $all = self::all();
        $all['logo_url'] = Media::url($all['logo_path']);
        unset($all['logo_path']);

        return $all;
    }

    public static function put(string $key, ?string $value): void
    {
        if (array_key_exists($key, self::DEFAULTS)) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
