<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LearningCategoryResource;
use App\Http\Resources\LearningMaterialResource;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use Illuminate\Http\Request;

class LearningMaterialController extends Controller
{
    public function categories()
    {
        $categories = LearningCategory::withCount(['materials' => fn ($q) => $q->published()])
            ->orderBy('id')
            ->get();

        return LearningCategoryResource::collection($categories);
    }

    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'featured' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = LearningMaterial::published()
            ->with('category')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('summary', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->whereHas(
                'category', fn ($c) => $c->where('slug', $request->input('category'))
            ))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->latest('id');

        return LearningMaterialResource::collection(
            $query->paginate($request->integer('per_page', 12))->withQueryString()
        );
    }

    public function show(string $slug)
    {
        $material = LearningMaterial::published()
            ->where('slug', $slug)
            ->with(['category', 'motifs' => fn ($q) => $q->published()->with('primaryImage')])
            ->firstOrFail();

        $material->setRelation('related', LearningMaterial::published()
            ->whereKeyNot($material->id)
            ->where('category_id', $material->category_id)
            ->with('category')
            ->limit(3)
            ->get());

        // Quiz terkait: kategori quiz dengan slug yang sama dengan kategori materi
        $material->setRelation('relatedQuizzes', Quiz::published()
            ->whereHas('category', fn ($q) => $q->where('slug', $material->category->slug))
            ->with('category')
            ->withCount('questions')
            ->get());

        return new LearningMaterialResource($material);
    }
}
