<?php

namespace App\Http\Resources\Admin;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $attributes = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'category' => $this->category,
            'status' => $this->status,
            'motif_id' => $this->motif_id,
            'motif' => $this->whenLoaded('motif', fn () => $this->motif ? [
                'id' => $this->motif->id,
                'name' => $this->motif->name,
            ] : null),
            'svg_url' => Media::url($this->svg_path),
            'preview_image' => Media::url($this->preview_image),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Isi SVG untuk pratinjau di panel admin (hanya pada detail)
            'svg' => $this->when(array_key_exists('svg_content', $attributes), fn () => $attributes['svg_content']),
            'region_count' => $this->when(array_key_exists('region_count', $attributes), fn () => $attributes['region_count']),
        ];
    }
}
