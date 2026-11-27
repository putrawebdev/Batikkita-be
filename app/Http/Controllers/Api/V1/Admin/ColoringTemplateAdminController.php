<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Resources\Admin\AdminTemplateResource;
use App\Models\ColoringTemplate;
use App\Support\ImageStore;
use App\Support\SvgValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ColoringTemplateAdminController extends AdminResourceController
{
    protected function model(): string { return ColoringTemplate::class; }
    protected function resource(): string { return AdminTemplateResource::class; }
    protected function searchable(): array { return ['name', 'description']; }
    protected function filterable(): array { return ['category', 'motif_id']; }
    protected function with(): array { return ['motif']; }
    protected function nested(): array { return ['svg']; }

    protected function rules(?Model $record): array
    {
        $req = $record ? 'sometimes' : 'required';

        return [
            'name' => [$req, 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['nullable', 'string', 'max:100'],
            'motif_id' => ['nullable', 'integer', 'exists:motifs,id'],
            'status' => ['sometimes', 'in:draft,published'],
            // SVG hanya diunggah saat membuat; mengganti file lewat endpoint /svg
            'svg' => $record ? ['prohibited'] : ['required', 'file', 'max:1024'],
        ];
    }

    protected function prepare(array $data, ?Model $record, Request $request): array
    {
        if (! $record) {
            $result = SvgValidator::validate($request->file('svg'));
            $path = $this->storeSvg($result['content']);

            $data['svg_path'] = $path;
            $data['preview_image'] = $path; // SVG yang sama dipakai sebagai pratinjau
        }

        return $data;
    }

    protected function decorate(Model $record): void
    {
        $disk = Storage::disk('public');

        if ($record->svg_path && $disk->exists($record->svg_path)) {
            $record->setAttribute('svg_content', $disk->get($record->svg_path));

            try {
                $record->setAttribute('region_count', SvgValidator::validateContent($record->svg_content)['regions']);
            } catch (\Throwable) {
                // file lama yang tidak lolos validasi: tampilkan tanpa jumlah area
            }
        }
    }

    protected function guardPublish(Model $record): void
    {
        if (! $record->svg_path || ! Storage::disk('public')->exists($record->svg_path)) {
            $this->fail('status', 'File SVG template tidak ditemukan, tidak dapat dipublikasikan.');
        }
    }

    protected function deleting(Model $record): void
    {
        ImageStore::delete($record->svg_path);
    }

    /** Ganti file SVG template (divalidasi ulang). */
    public function replaceSvg(Request $request, int $id)
    {
        $template = ColoringTemplate::findOrFail($id);

        $request->validate(['svg' => ['required', 'file', 'max:1024']]);
        $result = SvgValidator::validate($request->file('svg'));

        $old = $template->svg_path;
        $path = $this->storeSvg($result['content']);

        $template->forceFill(['svg_path' => $path, 'preview_image' => $path])->save();
        ImageStore::delete($old);

        return $this->detail($template);
    }

    private function storeSvg(string $content): string
    {
        $path = 'templates/' . Str::uuid() . '.svg';
        Storage::disk('public')->put($path, $content);

        return $path;
    }
}
