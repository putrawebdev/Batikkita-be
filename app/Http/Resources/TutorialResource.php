<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TutorialResource extends JsonResource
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

            // Detail: muncul jika relasi 'steps' dimuat
            $this->mergeWhen($this->resource->relationLoaded('steps'), fn () => [
                'video_url' => $this->video_url,
                'tools' => $this->tools ?? [],
                'materials' => $this->materials ?? [],
                'steps' => $this->steps->map(fn ($step) => [
                    'id' => $step->id,
                    'step_number' => $step->step_number,
                    'title' => $step->title,
                    'description' => $step->description,
                    'image' => Media::url($step->image),
                ])->values(),
                'related' => TutorialResource::collection($this->whenLoaded('related')),
            ]),
        ];
    }
}
