<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ColoringTemplateResource;
use App\Models\ColoringTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ColoringTemplateController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = ColoringTemplate::published()
            ->with('motif')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->input('category')))
            ->orderBy('name');

        return ColoringTemplateResource::collection(
            $query->paginate($request->integer('per_page', 12))->withQueryString()
        );
    }

    public function show(int $id)
    {
        $template = ColoringTemplate::published()->with('motif')->findOrFail($id);

        $disk = Storage::disk('public');
        $content = $disk->exists($template->svg_path)
            ? $disk->get($template->svg_path)
            : $this->readBundledTemplate($template->svg_path);

        abort_unless($content !== null, 404, 'File template tidak ditemukan.');
        $template->setAttribute('svg_content', $content);

        return new ColoringTemplateResource($template);
    }

    private function readBundledTemplate(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $file = database_path('seeders/assets/templates/' . basename($path));

        return is_file($file) ? file_get_contents($file) ?: null : null;
    }
}
