<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MotifResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'region' => $this->region,
            'category' => $this->category,
            'description' => $this->description,
            'is_featured' => $this->is_featured,
            'image' => $this->whenLoaded('primaryImage', fn () => Media::url($this->primaryImage?->image_path)),

            // Bagian detail hanya muncul jika relasi 'images' dimuat (halaman detail)
            $this->mergeWhen($this->resource->relationLoaded('images'), fn () => [
                'history' => $this->history,
                'philosophy' => $this->philosophy,
                'characteristics' => $this->characteristics,
                'traditional_colors' => $this->traditional_colors,
                'images' => $this->images->map(fn ($img) => [
                    'id' => $img->id,
                    'url' => Media::url($img->image_path),
                    'is_primary' => $img->is_primary,
                ])->values(),
                'coloring_template_id' => $this->whenLoaded(
                    'coloringTemplates',
                    fn () => $this->coloringTemplates->first()?->id
                ),
                'related' => MotifResource::collection($this->whenLoaded('related')),
            ]),
        ];
    }
}
