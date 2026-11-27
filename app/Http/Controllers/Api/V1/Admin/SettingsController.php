<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Support\ImageStore;
use App\Support\SiteSettings;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show()
    {
        return response()->json(['data' => SiteSettings::present()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['sometimes', 'required', 'string', 'max:60'],
            'site_tagline' => ['sometimes', 'nullable', 'string', 'max:100'],
            'site_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'instagram_url' => ['sometimes', 'nullable', 'url:http,https', 'max:200'],
            'youtube_url' => ['sometimes', 'nullable', 'url:http,https', 'max:200'],
            'facebook_url' => ['sometimes', 'nullable', 'url:http,https', 'max:200'],
            'tiktok_url' => ['sometimes', 'nullable', 'url:http,https', 'max:200'],
        ]);

        // Hanya kunci yang diizinkan; logo_path dsb. tidak bisa disuntikkan lewat sini
        foreach (SiteSettings::EDITABLE as $key) {
            if (array_key_exists($key, $data)) {
                SiteSettings::put($key, $data[$key] ?? '');
            }
        }

        return $this->show();
    }

    public function logo(Request $request)
    {
        $request->validate(['logo' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048']]);

        $old = SiteSettings::all()['logo_path'];
        $path = $request->file('logo')->store('branding', 'public');

        SiteSettings::put('logo_path', $path);
        ImageStore::delete($old);

        return $this->show();
    }

    public function removeLogo()
    {
        ImageStore::delete(SiteSettings::all()['logo_path']);
        SiteSettings::put('logo_path', null);

        return $this->show();
    }
}
