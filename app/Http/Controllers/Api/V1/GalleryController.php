<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArtworkResource;
use App\Models\Artwork;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:newest,oldest'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $artworks = Artwork::gallery()
            ->whereNotNull('image_path')
            ->with(['user:id,name,profile_image', 'template:id,name'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            });

        $request->input('sort') === 'oldest' ? $artworks->oldest('id') : $artworks->latest('id');

        return ArtworkResource::collection(
            $artworks->paginate($request->integer('per_page', 12))->withQueryString()
        );
    }

    public function show(int $id)
    {
        $artwork = Artwork::gallery()
            ->whereNotNull('image_path')
            ->with(['user:id,name,profile_image', 'template:id,name'])
            ->findOrFail($id);

        return new ArtworkResource($artwork);
    }
}
