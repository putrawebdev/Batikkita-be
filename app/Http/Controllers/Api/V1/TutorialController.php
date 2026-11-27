<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TutorialResource;
use App\Models\Tutorial;
use Illuminate\Http\Request;

class TutorialController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['nullable', 'in:pemula,menengah,mahir'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Tutorial::published()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->input('category')))
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->input('difficulty')))
            ->latest('id');

        return TutorialResource::collection(
            $query->paginate($request->integer('per_page', 12))->withQueryString()
        );
    }

    public function filters()
    {
        return response()->json(['data' => [
            'categories' => Tutorial::published()->distinct()->orderBy('category')->pluck('category'),
            'difficulties' => ['pemula', 'menengah', 'mahir'],
        ]]);
    }

    public function show(string $slug)
    {
        $tutorial = Tutorial::published()->where('slug', $slug)->with('steps')->firstOrFail();

        $tutorial->setRelation('related', Tutorial::published()
            ->whereKeyNot($tutorial->id)
            ->where('category', $tutorial->category)
            ->limit(3)
            ->get());

        return new TutorialResource($tutorial);
    }
}
