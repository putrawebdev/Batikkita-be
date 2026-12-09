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
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $artworks = $this->own($request)
            ->with('template:id,name')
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
        $artwork->is_public = false;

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
        $artwork->is_public = false;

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

}
