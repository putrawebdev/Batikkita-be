<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artwork;
use App\Models\ColoringTemplate;
use App\Models\LearningMaterial;
use App\Models\Motif;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Tutorial;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function storageDiagnostic()
    {
        $disk = Storage::disk('public');

        return response()->json(['data' => [
            'configured_root' => config('filesystems.disks.public.root'),
            'resolved_path' => $disk->path(''),
            'motif_files' => $disk->files('motifs'),
        ]]);
    }

    public function index()
    {
        $types = [
            'motifs' => [Motif::class, 'name'],
            'materials' => [LearningMaterial::class, 'title'],
            'tutorials' => [Tutorial::class, 'title'],
            'quizzes' => [Quiz::class, 'title'],
            'templates' => [ColoringTemplate::class, 'name'],
        ];

        $stats = [
            'users' => User::count(),
            'artworks' => Artwork::count(),
        ];
        $content = [];
        $updates = collect();

        foreach ($types as $key => [$class, $titleColumn]) {
            $stats[$key] = $class::count();
            $content[$key] = [
                'published' => $class::where('status', 'published')->count(),
                'draft' => $class::where('status', 'draft')->count(),
            ];

            $class::latest('updated_at')->limit(5)->get()->each(function (Model $m) use ($updates, $key, $titleColumn) {
                $updates->push([
                    'type' => $key,
                    'title' => $m->getAttribute($titleColumn),
                    'status' => $m->status,
                    'updated_at' => $m->updated_at,
                ]);
            });
        }

        return response()->json(['data' => [
            'stats' => $stats,
            'activity' => $this->activity(7),
            'content' => $content,
            'recent' => [
                'users' => User::latest('id')->limit(5)->get(['id', 'name', 'created_at']),
                'artworks' => Artwork::with('user:id,name')->latest('id')->limit(5)->get()->map(fn ($a) => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'creator' => $a->user?->name,
                    'created_at' => $a->created_at,
                ]),
                'content_updates' => $updates->sortByDesc('updated_at')->take(5)->values(),
            ],
        ]]);
    }

    /** Aktivitas harian N hari terakhir (termasuk hari ini). */
    private function activity(int $days): array
    {
        $since = now()->subDays($days - 1)->startOfDay();

        $count = fn ($rows) => $rows->groupBy(fn ($d) => $d->toDateString())->map->count();

        $registrations = $count(User::where('created_at', '>=', $since)->pluck('created_at'));
        $attempts = $count(QuizAttempt::where('created_at', '>=', $since)->pluck('created_at'));
        $artworks = $count(Artwork::where('created_at', '>=', $since)->pluck('created_at'));

        return collect(range($days - 1, 0))->map(function ($ago) use ($registrations, $attempts, $artworks) {
            $date = now()->subDays($ago)->toDateString();

            return [
                'date' => $date,
                'registrations' => $registrations->get($date, 0),
                'quiz_attempts' => $attempts->get($date, 0),
                'artworks' => $artworks->get($date, 0),
            ];
        })->all();
    }
}
