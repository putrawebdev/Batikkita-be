<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Support\Media;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    /** Unggah gambar untuk disisipkan di editor rich text (isi materi). */
    public function image(Request $request)
    {
        $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $path = $request->file('image')->store('uploads', 'public');

        return response()->json(['data' => ['url' => Media::url($path), 'path' => $path]], 201);
    }
}
