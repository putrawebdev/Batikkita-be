<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuizAttemptResource;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;

class QuizAttemptController extends Controller
{
    public function show(Request $request, string $uuid)
    {
        $attempt = QuizAttempt::where('uuid', $uuid)->firstOrFail();

        // Hasil milik guest dapat dibuka lewat uuid (tidak bisa ditebak).
        // Hasil milik user login hanya boleh dibuka pemiliknya atau admin.
        if ($attempt->user_id !== null) {
            $user = $request->user('sanctum');
            abort_unless(
                $user && ($user->id === $attempt->user_id || $user->isAdmin()),
                403,
                'Kamu tidak berhak melihat hasil ini.'
            );
        }

        return new QuizAttemptResource(QuizController::withReview($attempt));
    }
}
