<?php

namespace App\Http\Resources\Admin;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminTutorialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'category' => $this->category,
            'cover_image' => Media::url($this->cover_image),
            'duration' => $this->duration,
            'difficulty' => $this->difficulty,
            'status' => $this->status,
            'steps_count' => $this->whenCounted('steps'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            $this->mergeWhen($this->resource->relationLoaded('steps'), fn () => [
                'video_url' => $this->video_url,
                'tools' => $this->tools ?? [],
                'materials' => $this->materials ?? [],
                'steps' => $this->steps->map(fn ($s) => [
                    'id' => $s->id,
                    'step_number' => $s->step_number,
                    'title' => $s->title,
                    'description' => $s->description,
                    'image' => Media::url($s->image),
                ])->values(),
            ]),
        ];
    }
}
