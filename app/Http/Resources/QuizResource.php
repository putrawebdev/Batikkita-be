<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'difficulty' => $this->difficulty,
            'category' => $this->whenLoaded('category', fn () => [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'questions_count' => $this->whenCounted('questions'),
            // perkiraan 1 menit per soal
            'estimated_minutes' => $this->whenCounted('questions', fn () => max(1, (int) $this->questions_count)),

            // Soal hanya dikirim di detail. Kunci jawaban & penjelasan TIDAK pernah ikut.
            'questions' => $this->whenLoaded('questions', fn () => $this->questions->map(fn ($q) => [
                'id' => $q->id,
                'order' => $q->order,
                'question' => $q->question,
                'image' => Media::url($q->image),
                'options' => $q->options->map(fn ($o) => [
                    'id' => $o->id,
                    'text' => $o->option_text,
                ])->values(),
            ])->values()),
        ];
    }
}
