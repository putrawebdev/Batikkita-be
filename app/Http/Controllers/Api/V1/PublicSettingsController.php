<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\SiteSettings;

class PublicSettingsController extends Controller
{
    /** Nama, tagline, deskripsi, logo, dan tautan sosial untuk navbar, footer, dan halaman Tentang. */
    public function show()
    {
        return response()->json(['data' => SiteSettings::present()]);
    }
}
