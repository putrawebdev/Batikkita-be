<?php

use App\Http\Controllers\Api\V1\Admin\ColoringTemplateAdminController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\GalleryModerationController;
use App\Http\Controllers\Api\V1\Admin\LearningMaterialAdminController;
use App\Http\Controllers\Api\V1\Admin\MotifAdminController;
use App\Http\Controllers\Api\V1\Admin\QuizAdminController;
use App\Http\Controllers\Api\V1\Admin\SettingsController;
use App\Http\Controllers\Api\V1\Admin\TutorialAdminController;
use App\Http\Controllers\Api\V1\Admin\UploadController;
use App\Http\Controllers\Api\V1\Admin\UserAdminController;
use App\Http\Controllers\Api\V1\ArtworkController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ColoringTemplateController;
use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\LearningMaterialController;
use App\Http\Controllers\Api\V1\LearningProgressController;
use App\Http\Controllers\Api\V1\MotifController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublicSettingsController;
use App\Http\Controllers\Api\V1\QuizAttemptController;
use App\Http\Controllers\Api\V1\QuizController;
use App\Http\Controllers\Api\V1\QuizHistoryController;
use App\Http\Controllers\Api\V1\TutorialController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // --- Auth ---
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // --- Publik (guest boleh) ---
    Route::get('/motifs/filters', [MotifController::class, 'filters']);
    Route::get('/motifs', [MotifController::class, 'index']);
    Route::get('/motifs/{slug}', [MotifController::class, 'show']);

    Route::get('/learning-categories', [LearningMaterialController::class, 'categories']);
    Route::get('/learning-materials', [LearningMaterialController::class, 'index']);
    Route::get('/learning-materials/{slug}', [LearningMaterialController::class, 'show']);

    Route::get('/tutorials/filters', [TutorialController::class, 'filters']);
    Route::get('/tutorials', [TutorialController::class, 'index']);
    Route::get('/tutorials/{slug}', [TutorialController::class, 'show']);

    Route::get('/quizzes', [QuizController::class, 'index']);
    Route::get('/quizzes/{slug}', [QuizController::class, 'show']);
    Route::post('/quizzes/{slug}/submit', [QuizController::class, 'submit'])->middleware('throttle:30,1');
    Route::get('/quiz-attempts/{uuid}', [QuizAttemptController::class, 'show']);

    Route::get('/coloring-templates', [ColoringTemplateController::class, 'index']);
    Route::get('/coloring-templates/{id}', [ColoringTemplateController::class, 'show'])->whereNumber('id');

    Route::get('/gallery', [GalleryController::class, 'index']);
    Route::get('/gallery/{id}', [GalleryController::class, 'show'])->whereNumber('id');

    Route::get('/settings', [PublicSettingsController::class, 'show']);

    // --- Perlu login ---
    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // Profil
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:5,1');
        Route::post('/profile/photo', [ProfileController::class, 'updatePhoto']);
        Route::delete('/profile/photo', [ProfileController::class, 'removePhoto']);

        // Karya (Coloring Studio)
        Route::get('/artworks', [ArtworkController::class, 'index']);
        Route::get('/my-artworks', [ArtworkController::class, 'index']);
        Route::post('/artworks', [ArtworkController::class, 'store'])->middleware('throttle:30,1');
        Route::get('/artworks/{id}', [ArtworkController::class, 'show'])->whereNumber('id');
        Route::put('/artworks/{id}', [ArtworkController::class, 'update'])->whereNumber('id')->middleware('throttle:60,1');
        Route::delete('/artworks/{id}', [ArtworkController::class, 'destroy'])->whereNumber('id');
        Route::post('/artworks/{id}/publish', [ArtworkController::class, 'publish'])->whereNumber('id');
        Route::post('/artworks/{id}/unpublish', [ArtworkController::class, 'unpublish'])->whereNumber('id');

        // Riwayat quiz
        Route::get('/my-quiz-history', [QuizHistoryController::class, 'index']);
        Route::get('/quiz-attempts', [QuizHistoryController::class, 'index']);
        Route::post('/quiz-attempts/{uuid}/claim', [QuizHistoryController::class, 'claim']);

        // Progres belajar
        Route::get('/my-learning-progress', [LearningProgressController::class, 'index']);
        Route::post('/learning-materials/{slug}/progress', [LearningProgressController::class, 'update']);
    });

    // --- Admin ---
    Route::middleware(['auth:sanctum', EnsureUserIsActive::class, 'admin'])->prefix('admin')->group(function () {
        Route::get('/ping', fn () => ['ok' => true]); // sementara, untuk tes middleware
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::post('/uploads/image', [UploadController::class, 'image'])->middleware('throttle:60,1');

        // CRUD standar: daftar, detail, simpan, ubah, hapus, ubah status
        $crud = [
            'motifs' => MotifAdminController::class,
            'learning-materials' => LearningMaterialAdminController::class,
            'tutorials' => TutorialAdminController::class,
            'quizzes' => QuizAdminController::class,
            'coloring-templates' => ColoringTemplateAdminController::class,
        ];

        foreach ($crud as $path => $controller) {
            Route::get("/{$path}", [$controller, 'index']);
            Route::post("/{$path}", [$controller, 'store']);
            Route::get("/{$path}/{id}", [$controller, 'show'])->whereNumber('id');
            Route::put("/{$path}/{id}", [$controller, 'update'])->whereNumber('id');
            Route::delete("/{$path}/{id}", [$controller, 'destroy'])->whereNumber('id');
            Route::patch("/{$path}/{id}/status", [$controller, 'status'])->whereNumber('id');
        }

        // Motif: foto
        Route::post('/motifs/{id}/images', [MotifAdminController::class, 'addImage'])->whereNumber('id');
        Route::post('/motifs/{id}/images/{imageId}/primary', [MotifAdminController::class, 'setPrimaryImage'])->whereNumber(['id', 'imageId']);
        Route::delete('/motifs/{id}/images/{imageId}', [MotifAdminController::class, 'removeImage'])->whereNumber(['id', 'imageId']);

        // Materi
        Route::get('/learning-categories', [LearningMaterialAdminController::class, 'categories']);
        Route::post('/learning-materials/{id}/cover', [LearningMaterialAdminController::class, 'cover'])->whereNumber('id');

        // Tutorial
        Route::post('/tutorials/{id}/cover', [TutorialAdminController::class, 'cover'])->whereNumber('id');
        Route::post('/tutorials/{id}/steps/{stepId}/image', [TutorialAdminController::class, 'stepImage'])->whereNumber(['id', 'stepId']);

        // Quiz
        Route::get('/quiz-categories', [QuizAdminController::class, 'categories']);
        Route::post('/quizzes/{id}/questions/{questionId}/image', [QuizAdminController::class, 'questionImage'])->whereNumber(['id', 'questionId']);

        // Manajemen user
        Route::get('/users', [UserAdminController::class, 'index']);
        Route::get('/users/{id}', [UserAdminController::class, 'show'])->whereNumber('id');
        Route::patch('/users/{id}', [UserAdminController::class, 'update'])->whereNumber('id');

        // Moderasi galeri
        Route::get('/gallery', [GalleryModerationController::class, 'index']);
        Route::get('/gallery/{id}', [GalleryModerationController::class, 'show'])->whereNumber('id');
        Route::post('/gallery/{id}/hide', [GalleryModerationController::class, 'hide'])->whereNumber('id');
        Route::post('/gallery/{id}/unhide', [GalleryModerationController::class, 'unhide'])->whereNumber('id');
        Route::delete('/gallery/{id}', [GalleryModerationController::class, 'destroy'])->whereNumber('id');

        // Pengaturan website (profil admin & ganti password memakai /profile dan /profile/password)
        Route::get('/settings', [SettingsController::class, 'show']);
        Route::put('/settings', [SettingsController::class, 'update']);
        Route::post('/settings/logo', [SettingsController::class, 'logo']);
        Route::delete('/settings/logo', [SettingsController::class, 'removeLogo']);

        // Template coloring: ganti file SVG
        Route::post('/coloring-templates/{id}/svg', [ColoringTemplateAdminController::class, 'replaceSvg'])->whereNumber('id');
    });
});
