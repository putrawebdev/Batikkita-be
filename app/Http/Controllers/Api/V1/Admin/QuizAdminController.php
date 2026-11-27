<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Resources\Admin\AdminQuizResource;
use App\Models\Quiz;
use App\Models\QuizCategory;
use App\Support\ImageStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class QuizAdminController extends AdminResourceController
{
    protected function model(): string { return Quiz::class; }
    protected function resource(): string { return AdminQuizResource::class; }
    protected function searchable(): array { return ['title', 'description']; }
    protected function filterable(): array { return ['category_id', 'difficulty']; }
    protected function with(): array { return ['category']; }
    protected function detailWith(): array { return ['category', 'questions.options']; }
    protected function counts(): array { return ['questions']; }
    protected function nested(): array { return ['questions']; }

    protected function rules(?Model $record): array
    {
        $req = $record ? 'sometimes' : 'required';

        return [
            'category_id' => [$req, 'integer', 'exists:quiz_categories,id'],
            'title' => [$req, 'string', 'max:200'],
            'slug' => $this->slugRule('quizzes', $record),
            'description' => ['nullable', 'string', 'max:1000'],
            'difficulty' => ['sometimes', 'in:mudah,sedang,sulit'],
            'status' => ['sometimes', 'in:draft,published'],
            'questions' => ['sometimes', 'array', 'max:100'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.question' => ['required', 'string', 'max:1000'],
            'questions.*.explanation' => ['nullable', 'string', 'max:2000'],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:6'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.option_text' => ['required', 'string', 'max:300'],
            'questions.*.options.*.is_correct' => ['required', 'boolean'],
        ];
    }

    protected function prepare(array $data, ?Model $record, Request $request): array
    {
        return $this->withSlug($data, $record, 'title');
    }

    /** Setiap soal harus punya tepat satu jawaban benar. */
    protected function check(array $validated, ?Model $record): void
    {
        foreach (array_values($validated['questions'] ?? []) as $i => $question) {
            $correct = collect($question['options'])->filter(fn ($o) => filter_var($o['is_correct'], FILTER_VALIDATE_BOOLEAN))->count();

            if ($correct !== 1) {
                $this->fail("questions.{$i}.options", 'Setiap soal harus memiliki tepat satu jawaban benar.');
            }
        }
    }

    /** Soal & pilihan disinkronkan berdasarkan id agar riwayat jawaban lama tidak rusak tanpa perlu. */
    protected function saved(Model $record, array $validated, Request $request): void
    {
        if (! array_key_exists('questions', $validated)) {
            return;
        }

        $existingQ = $record->questions()->with('options')->get()->keyBy('id');
        $keepQ = [];

        foreach (array_values($validated['questions']) as $i => $data) {
            $id = $data['id'] ?? null;
            $question = ($id && $existingQ->has($id)) ? $existingQ[$id] : $record->questions()->make();

            $question->fill([
                'question' => $data['question'],
                'explanation' => $data['explanation'] ?? null,
                'order' => $i + 1,
            ]);
            $record->questions()->save($question);
            $keepQ[] = $question->id;

            $existingO = $existingQ->has($question->id) ? $existingQ[$question->id]->options->keyBy('id') : collect();
            $keepO = [];

            foreach ($data['options'] as $optionData) {
                $oid = $optionData['id'] ?? null;
                $option = ($oid && $existingO->has($oid)) ? $existingO[$oid] : $question->options()->make();

                $option->fill([
                    'option_text' => $optionData['option_text'],
                    'is_correct' => filter_var($optionData['is_correct'], FILTER_VALIDATE_BOOLEAN),
                ]);
                $question->options()->save($option);
                $keepO[] = $option->id;
            }

            foreach ($existingO->except($keepO) as $old) {
                $old->delete();
            }
        }

        foreach ($existingQ->except($keepQ) as $old) {
            ImageStore::delete($old->image);
            $old->delete();
        }
    }

    protected function guardPublish(Model $record): void
    {
        $questions = $record->questions()->with('options')->get();

        if ($questions->isEmpty()) {
            $this->fail('status', 'Quiz belum memiliki soal, tidak dapat dipublikasikan.');
        }

        foreach ($questions as $question) {
            if ($question->options->count() < 2 || $question->options->where('is_correct', true)->count() !== 1) {
                $this->fail('status', 'Ada soal yang belum lengkap (minimal 2 pilihan dan tepat 1 jawaban benar).');
            }
        }
    }

    protected function deleting(Model $record): void
    {
        foreach ($record->questions as $question) {
            ImageStore::delete($question->image);
        }
    }

    public function categories()
    {
        return response()->json(['data' => QuizCategory::orderBy('id')->get(['id', 'name', 'slug'])]);
    }

    public function questionImage(Request $request, int $id, int $questionId)
    {
        $quiz = Quiz::findOrFail($id);
        $question = $quiz->questions()->findOrFail($questionId);

        $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $this->replaceFile($question, 'image', $request->file('image'), 'quiz');

        return $this->detail($quiz);
    }
}
