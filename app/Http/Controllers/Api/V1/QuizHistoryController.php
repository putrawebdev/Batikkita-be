<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuizAttemptResource;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;

class QuizHistoryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);

        $attempts = QuizAttempt::where('user_id', $request->user()->id)
            ->with('quiz.category')
            ->latest('completed_at')
            ->latest('id')
            ->paginate($request->integer('per_page', 10));

        return QuizAttemptResource::collection($attempts);
    }

    /** Menautkan hasil quiz yang dikerjakan sebagai guest ke akun yang baru login/daftar. */
    public function claim(Request $request, string $uuid)
    {
        $attempt = QuizAttempt::where('uuid', $uuid)->firstOrFail();
        $user = $request->user();

        abort_if(
            $attempt->user_id !== null && $attempt->user_id !== $user->id,
            403,
            'Hasil ini sudah dimiliki akun lain.'
        );

        if ($attempt->user_id === null) {
            $attempt->update(['user_id' => $user->id]);
        }

        return new QuizAttemptResource($attempt->load('quiz.category'));
    }
}
