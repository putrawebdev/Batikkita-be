<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArtworkRequest;
use App\Http\Resources\ArtworkResource;
use App\Models\Artwork;
use App\Support\ImageStore;
use Illuminate\Http\Request;

class ArtworkController extends Controller
{
    /** Karya milik user yang login. Query selalu dibatasi user_id, jadi karya orang lain = 404. */
    private function own(Request $request)
    {
        return Artwork::where('user_id', $request->user()->id);
    }

    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:draft,published'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $artworks = $this->own($request)
            ->with('template:id,name')
            ->when($request->input('status') === 'draft', fn ($q) => $q->where('is_public', false))
            ->when($request->input('status') === 'published', fn ($q) => $q->where('is_public', true))
            ->latest('updated_at')
            ->paginate($request->integer('per_page', 12))
            ->withQueryString();

        return ArtworkResource::collection($artworks);
    }

    public function store(ArtworkRequest $request)
    {
        $data = $request->safe()->only(['title', 'template_id', 'coloring_data']);

        $artwork = new Artwork($data);
        $artwork->user_id = $request->user()->id;
        $artwork->is_public = false; // privat sampai pemilik memilih publish

        if ($request->filled('image')) {
            $artwork->image_path = ImageStore::storePng($request->input('image'), 'artworks/' . $request->user()->id);
        }

        $artwork->save();

        return (new ArtworkResource($artwork->load('template:id,name')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $id)
    {
        return new ArtworkResource($this->own($request)->with('template:id,name')->findOrFail($id));
    }

    public function update(ArtworkRequest $request, int $id)
    {
        $artwork = $this->own($request)->findOrFail($id);

        $artwork->fill($request->safe()->only(['title', 'template_id', 'coloring_data']));

        if ($request->filled('image')) {
            $newPath = ImageStore::storePng($request->input('image'), 'artworks/' . $request->user()->id);
            ImageStore::delete($artwork->image_path);
            $artwork->image_path = $newPath;
        }

        $artwork->save();

        return new ArtworkResource($artwork->load('template:id,name'));
    }

    public function destroy(Request $request, int $id)
    {
        $artwork = $this->own($request)->findOrFail($id);

        ImageStore::delete($artwork->image_path);
        $artwork->delete();

        return response()->noContent();
    }

    public function publish(Request $request, int $id)
    {
        $artwork = $this->own($request)->findOrFail($id);

        abort_if($artwork->is_hidden, 403, 'Karya ini disembunyikan moderator dan tidak dapat dipublikasikan.');
        abort_unless($artwork->image_path, 422, 'Simpan gambar karya terlebih dahulu sebelum dipublikasikan.');

        $artwork->update(['is_public' => true]);

        return new ArtworkResource($artwork->load('template:id,name'));
    }

    public function unpublish(Request $request, int $id)
    {
        $artwork = $this->own($request)->findOrFail($id);
        $artwork->update(['is_public' => false]);

        return new ArtworkResource($artwork->load('template:id,name'));
    }
}
