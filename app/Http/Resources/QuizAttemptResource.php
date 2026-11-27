<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $score = $this->score;

        $message = match (true) {
            $score >= 80 => 'Luar biasa! Kamu sangat mengenal batik Indonesia.',
            $score >= 60 => 'Bagus! Kamu sudah cukup mengenal batik Indonesia.',
            default => 'Ayo belajar lagi, masih banyak cerita batik yang menarik.',
        };

        return [
            'uuid' => $this->uuid,
            'quiz' => $this->whenLoaded('quiz', fn () => [
                'title' => $this->quiz->title,
                'slug' => $this->quiz->slug,
            ]),
            'score' => $score,
            'percentage' => $score,
            'correct_count' => $this->correct_count,
            'incorrect_count' => $this->total_questions - $this->correct_count,
            'total_questions' => $this->total_questions,
            'completed_at' => $this->completed_at,
            'message' => $message,

            'review' => $this->whenLoaded('answers', fn () => $this->answers
                ->sortBy(fn ($a) => $a->question->order)
                ->map(fn ($a) => [
                    'question_id' => $a->question_id,
                    'question' => $a->question->question,
                    'image' => Media::url($a->question->image),
                    'explanation' => $a->question->explanation,
                    'is_correct' => $a->is_correct,
                    'selected_option_id' => $a->selected_option_id,
                    'correct_option_id' => $a->question->options->firstWhere('is_correct', true)?->id,
                    'options' => $a->question->options->map(fn ($o) => [
                        'id' => $o->id,
                        'text' => $o->option_text,
                        'is_correct' => $o->is_correct,
                        'selected' => $o->id === $a->selected_option_id,
                    ])->values(),
                ])->values()),

            'recommended_materials' => LearningMaterialResource::collection($this->whenLoaded('recommended')),
        ];
    }
}
