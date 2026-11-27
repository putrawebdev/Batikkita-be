<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Resources\Admin\AdminMaterialResource;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Support\HtmlSanitizer;
use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LearningMaterialAdminController extends AdminResourceController
{
    protected function model(): string { return LearningMaterial::class; }
    protected function resource(): string { return AdminMaterialResource::class; }
    protected function searchable(): array { return ['title', 'summary']; }
    protected function filterable(): array { return ['category_id']; }
    protected function with(): array { return ['category']; }
    protected function detailWith(): array { return ['category', 'motifs']; }
    protected function nested(): array { return ['motif_ids']; }

    protected function rules(?Model $record): array
    {
        $req = $record ? 'sometimes' : 'required';

        return [
            'category_id' => [$req, 'integer', 'exists:learning_categories,id'],
            'title' => [$req, 'string', 'max:200'],
            'slug' => $this->slugRule('learning_materials', $record),
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => [$req, 'string', 'max:200000'],
            'reading_time' => ['nullable', 'integer', 'min:1', 'max:180'],
            'is_featured' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'in:draft,published'],
            'motif_ids' => ['sometimes', 'array', 'max:20'],
            'motif_ids.*' => ['integer', 'exists:motifs,id'],
        ];
    }

    protected function prepare(array $data, ?Model $record, Request $request): array
    {
        $data = $this->withSlug($data, $record, 'title');

        if (array_key_exists('reading_time', $data) && $data['reading_time'] === null) {
            unset($data['reading_time']); // kolom wajib terisi; null dianggap tidak dikirim
        }

        if (array_key_exists('content', $data)) {
            // Isi dari editor rich text selalu dibersihkan sebelum disimpan
            $data['content'] = HtmlSanitizer::clean($data['content']);

            if (! isset($data['reading_time'])) {
                $words = str_word_count(strip_tags($data['content']));
                $data['reading_time'] = max(1, (int) ceil($words / 200));
            }
        }

        return $data;
    }

    protected function saved(Model $record, array $validated, Request $request): void
    {
        if (array_key_exists('motif_ids', $validated)) {
            $record->motifs()->sync($validated['motif_ids']);
        }
    }

    protected function deleting(Model $record): void
    {
        ImageStore::delete($record->cover_image);
    }

    public function categories()
    {
        return response()->json(['data' => LearningCategory::orderBy('id')->get(['id', 'name', 'slug'])]);
    }

    public function cover(Request $request, int $id)
    {
        $material = LearningMaterial::findOrFail($id);

        $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $this->replaceFile($material, 'cover_image', $request->file('image'), 'academy');

        return $this->detail($material);
    }
}
