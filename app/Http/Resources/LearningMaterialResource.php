<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningMaterialResource extends JsonResource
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
            'category' => $this->whenLoaded('category', fn () => [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'created_at' => $this->created_at,

            // Detail: muncul jika relasi 'motifs' dimuat
            $this->mergeWhen($this->resource->relationLoaded('motifs'), fn () => [
                'content' => $this->content,
                'motifs' => MotifResource::collection($this->motifs),
                'related' => LearningMaterialResource::collection($this->whenLoaded('related')),
                'related_quizzes' => QuizResource::collection($this->whenLoaded('relatedQuizzes')),
            ]),
        ];
    }
}
