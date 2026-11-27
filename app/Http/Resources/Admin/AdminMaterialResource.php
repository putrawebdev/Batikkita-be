<?php

namespace App\Http\Resources\Admin;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminMaterialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'cover_image' => Media::url($this->cover_image),
            'reading_time' => $this->reading_time,
            'is_featured' => $this->is_featured,
            'status' => $this->status,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            $this->mergeWhen($this->resource->relationLoaded('motifs'), fn () => [
                'content' => $this->content,
                'motif_ids' => $this->motifs->pluck('id')->values(),
                'motifs' => $this->motifs->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])->values(),
            ]),
        ];
    }
}
