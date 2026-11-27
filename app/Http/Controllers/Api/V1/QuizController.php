<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitQuizRequest;
use App\Http\Resources\QuizAttemptResource;
use App\Http\Resources\QuizResource;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['nullable', 'in:mudah,sedang,sulit'],
        ]);

        $quizzes = Quiz::published()
            ->with('category')
            ->withCount('questions')
            ->when($request->filled('category'), fn ($q) => $q->whereHas(
                'category', fn ($c) => $c->where('slug', $request->input('category'))
            ))
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->input('difficulty')))
            ->orderBy('id')
            ->get();

        return QuizResource::collection($quizzes);
    }

    public function show(string $slug)
    {
        $quiz = Quiz::published()
            ->where('slug', $slug)
            ->with(['category', 'questions.options'])
            ->withCount('questions')
            ->firstOrFail();

        return new QuizResource($quiz);
    }

    public function submit(SubmitQuizRequest $request, string $slug)
    {
        $quiz = Quiz::published()->where('slug', $slug)->with('questions.options')->firstOrFail();

        // question_id => option_id (atau null jika tidak dijawab)
        $submitted = collect($request->validated('answers'))->mapWithKeys(fn ($a) => [
            (int) $a['question_id'] => isset($a['option_id']) ? (int) $a['option_id'] : null,
        ]);

        // Semua soal yang dikirim harus milik quiz ini
        if ($submitted->keys()->diff($quiz->questions->pluck('id'))->isNotEmpty()) {
            throw ValidationException::withMessages(['answers' => 'Ada soal yang bukan bagian dari quiz ini.']);
        }

        $rows = [];
        $correct = 0;

        foreach ($quiz->questions as $question) {
            $optionId = $submitted->get($question->id);
            $option = $optionId ? $question->options->firstWhere('id', $optionId) : null;

            // Pilihan harus milik soal tersebut
            if ($optionId && ! $option) {
                throw ValidationException::withMessages(['answers' => 'Ada pilihan jawaban yang tidak valid.']);
            }

            $isCorrect = (bool) ($option?->is_correct);
            $correct += $isCorrect ? 1 : 0;

            $rows[] = [
                'question_id' => $question->id,
                'selected_option_id' => $option?->id,
                'is_correct' => $isCorrect,
            ];
        }

        $total = $quiz->questions->count();

        $attempt = DB::transaction(function () use ($request, $quiz, $rows, $correct, $total) {
            $attempt = QuizAttempt::create([
                'user_id' => $request->user('sanctum')?->id, // null untuk guest
                'quiz_id' => $quiz->id,
                'score' => $total > 0 ? (int) round($correct / $total * 100) : 0,
                'correct_count' => $correct,
                'total_questions' => $total,
                'completed_at' => now(),
            ]);
            $attempt->answers()->createMany($rows);

            return $attempt;
        });

        return (new QuizAttemptResource($this->withReview($attempt)))
            ->response()
            ->setStatusCode(201);
    }

    /** Muat relasi yang dibutuhkan untuk halaman hasil. */
    public static function withReview(QuizAttempt $attempt): QuizAttempt
    {
        $attempt->load(['quiz.category', 'answers.question.options']);

        $attempt->setRelation('recommended', LearningMaterial::published()
            ->whereHas('category', fn ($q) => $q->where('slug', $attempt->quiz->category->slug))
            ->with('category')
            ->limit(3)
            ->get());

        return $attempt;
    }
}
