<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LearningMaterialResource;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\LearningProgress;
use Illuminate\Http\Request;

class LearningProgressController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $published = LearningMaterial::published()->with('category')->get();
        $progress = LearningProgress::where('user_id', $userId)->get()->keyBy('material_id');
        $completedIds = $progress->where('completed', true)->keys()->all();

        $total = $published->count();
        $done = $published->whereIn('id', $completedIds)->count();

        $card = fn ($m) => array_merge((new LearningMaterialResource($m))->resolve(), [
            'completed' => (bool) $progress[$m->id]->completed,
            'last_read_at' => $progress[$m->id]->updated_at,
        ]);

        $categories = LearningCategory::orderBy('id')->get()->map(function ($c) use ($published, $completedIds) {
            $inCategory = $published->where('category_id', $c->id);

            return [
                'name' => $c->name,
                'slug' => $c->slug,
                'total' => $inCategory->count(),
                'completed' => $inCategory->whereIn('id', $completedIds)->count(),
            ];
        });

        $recent = $published
            ->filter(fn ($m) => $progress->has($m->id))
            ->sortByDesc(fn ($m) => $progress[$m->id]->updated_at)
            ->take(5)
            ->map($card)
            ->values();

        $completed = $published->whereIn('id', $completedIds)->map($card)->values();

        return response()->json(['data' => [
            'stats' => [
                'completed_count' => $done,
                'total_materials' => $total,
                'percentage' => $total > 0 ? (int) round($done / $total * 100) : 0,
            ],
            'categories' => $categories,
            'recent' => $recent,
            'completed' => $completed,
        ]]);
    }

    /**
     * Tanpa field "completed": hanya mencatat materi dibaca (untuk "terakhir dibaca").
     * completed=true: tandai selesai. completed=false: batalkan selesai.
     */
    public function update(Request $request, string $slug)
    {
        $request->validate(['completed' => ['nullable', 'boolean']]);

        $material = LearningMaterial::published()->where('slug', $slug)->firstOrFail();

        $progress = LearningProgress::firstOrNew([
            'user_id' => $request->user()->id,
            'material_id' => $material->id,
        ]);

        if ($request->input('completed') !== null) {
            $done = $request->boolean('completed');
            $progress->completed = $done;
            $progress->completed_at = $done ? ($progress->completed_at ?? now()) : null;
        }

        if ($progress->exists && ! $progress->isDirty()) {
            $progress->touch(); // perbarui "terakhir dibaca"
        } else {
            $progress->save();
        }

        return response()->json(['data' => [
            'slug' => $material->slug,
            'completed' => (bool) $progress->completed,
            'completed_at' => $progress->completed_at,
            'last_read_at' => $progress->updated_at,
        ]]);
    }
}
