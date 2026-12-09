<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Resources\Admin\AdminMotifResource;
use App\Models\Motif;
use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MotifAdminController extends AdminResourceController
{
    protected function model(): string { return Motif::class; }
    protected function resource(): string { return AdminMotifResource::class; }
    protected function searchable(): array { return ['name', 'region', 'category', 'description']; }
    protected function filterable(): array { return ['region', 'category']; }
    protected function with(): array { return ['primaryImage']; }
    protected function detailWith(): array { return ['images']; }

    protected function rules(?Model $record): array
    {
        $req = $record ? 'sometimes' : 'required';

        return [
            'name' => [$req, 'string', 'max:150'],
            'slug' => $this->slugRule('motifs', $record),
            'region' => [$req, 'string', 'max:100'],
            'category' => [$req, 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'history' => ['nullable', 'string', 'max:20000'],
            'philosophy' => ['nullable', 'string', 'max:20000'],
            'characteristics' => ['nullable', 'string', 'max:5000'],
            'traditional_colors' => ['nullable', 'array', 'max:10'],
            'traditional_colors.*.name' => ['required', 'string', 'max:50'],
            'traditional_colors.*.hex' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'traditional_colors.*.meaning' => ['nullable', 'string', 'max:200'],
            'is_featured' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'in:draft,published'],
        ];
    }

    protected function prepare(array $data, ?Model $record, Request $request): array
    {
        return $this->withSlug($data, $record, 'name');
    }

    protected function deleting(Model $record): void
    {
        foreach ($record->images as $image) {
            ImageStore::delete($image->image_path);
        }
    }

    // ---- Galeri foto motif ----

    public function addImage(Request $request, int $id)
    {
        $motif = Motif::findOrFail($id);

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $path = $request->file('image')->store('motifs', 'public');
        $currentPrimary = $motif->images()->where('is_primary', true)->first();
        $hasStoredPrimary = $currentPrimary && Storage::disk('public')->exists($currentPrimary->image_path);
        $makePrimary = ! $hasStoredPrimary || $request->boolean('is_primary');

        DB::transaction(function () use ($motif, $path, $makePrimary) {
            if ($makePrimary) {
                $motif->images()->update(['is_primary' => false]);
            }
            $motif->images()->create([
                'image_path' => $path,
                'is_primary' => $makePrimary,
                'order' => ((int) $motif->images()->max('order')) + 1,
            ]);
        });

        return $this->detail($motif)->response()->setStatusCode(201);
    }

    public function setPrimaryImage(int $id, int $imageId)
    {
        $motif = Motif::findOrFail($id);
        $image = $motif->images()->findOrFail($imageId);

        DB::transaction(function () use ($motif, $image) {
            $motif->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return $this->detail($motif);
    }

    public function removeImage(int $id, int $imageId)
    {
        $motif = Motif::findOrFail($id);
        $image = $motif->images()->findOrFail($imageId);

        DB::transaction(function () use ($motif, $image) {
            $wasPrimary = $image->is_primary;

            ImageStore::delete($image->image_path);
            $image->delete();

            if ($wasPrimary) {
                $motif->images()->orderBy('order')->first()?->update(['is_primary' => true]);
            }
        });

        return $this->detail($motif);
    }
}
