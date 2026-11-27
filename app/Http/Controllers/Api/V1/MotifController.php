<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MotifResource;
use App\Models\Motif;
use Illuminate\Http\Request;

class MotifController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:name,-name,newest'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Motif::published()
            ->with('primaryImage')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('region', 'like', $term));
            })
            ->when($request->filled('region'), fn ($q) => $q->where('region', $request->input('region')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->input('category')))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true));

        match ($request->input('sort', 'name')) {
            '-name' => $query->orderByDesc('name'),
            'newest' => $query->latest('id'),
            default => $query->orderBy('name'),
        };

        return MotifResource::collection(
            $query->paginate($request->integer('per_page', 12))->withQueryString()
        );
    }

    public function filters()
    {
        $published = fn () => Motif::published()->distinct();

        return response()->json(['data' => [
            'regions' => $published()->orderBy('region')->pluck('region'),
            'categories' => $published()->orderBy('category')->pluck('category'),
        ]]);
    }

    public function show(string $slug)
    {
        $motif = Motif::published()
            ->where('slug', $slug)
            ->with(['images', 'coloringTemplates' => fn ($q) => $q->published()])
            ->firstOrFail();

        $related = Motif::published()
            ->whereKeyNot($motif->id)
            ->where(fn ($q) => $q->where('category', $motif->category)->orWhere('region', $motif->region))
            ->with('primaryImage')
            ->orderBy('name')
            ->limit(4)
            ->get();

        $motif->setRelation('related', $related);

        return new MotifResource($motif);
    }
}
