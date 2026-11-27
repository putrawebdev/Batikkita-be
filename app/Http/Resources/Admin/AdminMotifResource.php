<?php

namespace App\Http\Resources\Admin;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminMotifResource extends JsonResource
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
            'status' => $this->status,
            'image' => $this->whenLoaded('primaryImage', fn () => Media::url($this->primaryImage?->image_path)),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            $this->mergeWhen($this->resource->relationLoaded('images'), fn () => [
                'history' => $this->history,
                'philosophy' => $this->philosophy,
                'characteristics' => $this->characteristics,
                'traditional_colors' => $this->traditional_colors ?? [],
                'images' => $this->images->map(fn ($i) => [
                    'id' => $i->id,
                    'url' => Media::url($i->image_path),
                    'is_primary' => $i->is_primary,
                    'order' => $i->order,
                ])->values(),
            ]),
        ];
    }
}
