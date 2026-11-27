<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminArtworkResource;
use App\Models\Artwork;
use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class GalleryModerationController extends Controller
{
    /**
     * Hanya karya yang dikirim ke galeri (publik) atau yang sudah disembunyikan.
     * Karya privat milik user tidak dapat dibuka admin.
     */
    private function base(): Builder
    {
        return Artwork::query()
            ->with(['user:id,name,email', 'template:id,name'])
            ->where(fn ($q) => $q->where('is_public', true)->orWhere('is_hidden', true));
    }

    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'visibility' => ['nullable', 'in:visible,hidden'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $artworks = $this->base()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->when($request->input('visibility') === 'visible', fn ($q) => $q->where('is_hidden', false))
            ->when($request->input('visibility') === 'hidden', fn ($q) => $q->where('is_hidden', true))
            ->latest('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return AdminArtworkResource::collection($artworks);
    }

    public function show(int $id)
    {
        return new AdminArtworkResource($this->base()->findOrFail($id));
    }

    public function hide(int $id)
    {
        $artwork = $this->base()->findOrFail($id);
        $artwork->forceFill(['is_hidden' => true])->save();

        return new AdminArtworkResource($artwork);
    }

    public function unhide(int $id)
    {
        $artwork = $this->base()->findOrFail($id);
        $artwork->forceFill(['is_hidden' => false])->save();

        return new AdminArtworkResource($artwork);
    }

    public function destroy(int $id)
    {
        $artwork = $this->base()->findOrFail($id);

        ImageStore::delete($artwork->image_path);
        $artwork->delete();

        return response()->noContent();
    }
}
