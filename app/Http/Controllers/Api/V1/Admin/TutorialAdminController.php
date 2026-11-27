<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Resources\Admin\AdminTutorialResource;
use App\Models\Tutorial;
use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class TutorialAdminController extends AdminResourceController
{
    protected function model(): string { return Tutorial::class; }
    protected function resource(): string { return AdminTutorialResource::class; }
    protected function searchable(): array { return ['title', 'description']; }
    protected function filterable(): array { return ['category', 'difficulty']; }
    protected function with(): array { return []; }
    protected function detailWith(): array { return ['steps']; }
    protected function counts(): array { return ['steps']; }
    protected function nested(): array { return ['steps']; }

    protected function rules(?Model $record): array
    {
        $req = $record ? 'sometimes' : 'required';

        return [
            'title' => [$req, 'string', 'max:200'],
            'slug' => $this->slugRule('tutorials', $record),
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => [$req, 'string', 'max:100'],
            'video_url' => ['nullable', 'url:http,https', 'max:300'],
            'duration' => ['sometimes', 'integer', 'min:1', 'max:1440'], // menit
            'difficulty' => ['sometimes', 'in:pemula,menengah,mahir'],
            'tools' => ['nullable', 'array', 'max:30'],
            'tools.*' => ['string', 'max:100'],
            'materials' => ['nullable', 'array', 'max:30'],
            'materials.*' => ['string', 'max:100'],
            'status' => ['sometimes', 'in:draft,published'],
            'steps' => ['sometimes', 'array', 'max:50'],
            'steps.*.id' => ['nullable', 'integer'],
            'steps.*.title' => ['required', 'string', 'max:200'],
            'steps.*.description' => ['required', 'string', 'max:3000'],
        ];
    }

    protected function prepare(array $data, ?Model $record, Request $request): array
    {
        return $this->withSlug($data, $record, 'title');
    }

    /** Langkah disinkronkan berdasarkan id: yang ada diperbarui, yang baru dibuat, yang hilang dihapus. Urutan = urutan array. */
    protected function saved(Model $record, array $validated, Request $request): void
    {
        if (! array_key_exists('steps', $validated)) {
            return;
        }

        $existing = $record->steps()->get()->keyBy('id');
        $keep = [];

        foreach (array_values($validated['steps']) as $i => $data) {
            $id = $data['id'] ?? null;
            $step = ($id && $existing->has($id)) ? $existing[$id] : $record->steps()->make();

            $step->fill([
                'title' => $data['title'],
                'description' => $data['description'],
                'step_number' => $i + 1,
            ]);
            $record->steps()->save($step);

            $keep[] = $step->id;
        }

        foreach ($existing->except($keep) as $old) {
            ImageStore::delete($old->image);
            $old->delete();
        }
    }

    protected function guardPublish(Model $record): void
    {
        if (! $record->steps()->exists()) {
            $this->fail('status', 'Tutorial belum memiliki langkah, tidak dapat dipublikasikan.');
        }
    }

    protected function deleting(Model $record): void
    {
        ImageStore::delete($record->cover_image);
        foreach ($record->steps as $step) {
            ImageStore::delete($step->image);
        }
    }

    public function cover(Request $request, int $id)
    {
        $tutorial = Tutorial::findOrFail($id);

        $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $this->replaceFile($tutorial, 'cover_image', $request->file('image'), 'tutorials');

        return $this->detail($tutorial);
    }

    public function stepImage(Request $request, int $id, int $stepId)
    {
        $tutorial = Tutorial::findOrFail($id);
        $step = $tutorial->steps()->findOrFail($stepId);

        $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $this->replaceFile($step, 'image', $request->file('image'), 'tutorials/steps');

        return $this->detail($tutorial);
    }
}
