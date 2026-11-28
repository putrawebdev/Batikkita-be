<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ColoringTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $attributes = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'category' => $this->category,
            'preview_image' => $this->preview_image
                ? Media::url($this->preview_image) . '?v=' . ($this->updated_at?->timestamp ?? '1')
                : null,
            'motif' => $this->whenLoaded('motif', fn () => $this->motif ? [
                'name' => $this->motif->name,
                'slug' => $this->motif->slug,
            ] : null),

            // Isi SVG dikirim langsung lewat API (detail) agar tidak terkendala CORS di file statis
            'svg_url' => $this->when(array_key_exists('svg_content', $attributes), Media::url($this->svg_path)),
            'svg' => $this->when(array_key_exists('svg_content', $attributes), fn () => $attributes['svg_content']),
        ];
    }
}
