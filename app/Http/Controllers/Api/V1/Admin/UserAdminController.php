<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminUserResource;
use App\Models\Artwork;
use App\Models\LearningProgress;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserAdminController extends Controller
{
    /** Query user beserta hitungan aktivitas (tanpa perlu relasi di model User). */
    private function query(): Builder
    {
        return User::query()->addSelect([
            'artworks_count' => Artwork::query()->selectRaw('count(*)')->whereColumn('artworks.user_id', 'users.id'),
            'quiz_attempts_count' => QuizAttempt::query()->selectRaw('count(*)')->whereColumn('quiz_attempts.user_id', 'users.id'),
            'completed_materials_count' => LearningProgress::query()->selectRaw('count(*)')
                ->whereColumn('learning_progress.user_id', 'users.id')->where('completed', true),
        ]);
    }

    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:user,admin'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $users = $this->query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('users.name', 'like', $term)->orWhere('users.email', 'like', $term));
            })
            ->when($request->filled('role'), fn ($q) => $q->where('users.role', $request->input('role')))
            ->when($request->filled('status'), fn ($q) => $q->where('users.is_active', $request->input('status') === 'active'))
            ->latest('users.id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return AdminUserResource::collection($users);
    }

    public function show(int $id)
    {
        return new AdminUserResource($this->query()->findOrFail($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'role' => ['sometimes', 'in:user,admin'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = User::findOrFail($id);
        $isSelf = $request->user()->id === $user->id;

        // Admin tidak boleh mencabut hak atau mengunci dirinya sendiri
        abort_if(
            $isSelf && isset($data['role']) && $data['role'] !== $user->role,
            403,
            'Kamu tidak dapat mengubah role akunmu sendiri.'
        );
        abort_if(
            $isSelf && array_key_exists('is_active', $data) && ! $data['is_active'],
            403,
            'Kamu tidak dapat menonaktifkan akunmu sendiri.'
        );

        // role & is_active tidak ada di $fillable, jadi hanya bisa diubah di sini
        $user->forceFill($data)->save();

        if (array_key_exists('is_active', $data) && ! $data['is_active']) {
            $user->tokens()->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        return new AdminUserResource($this->query()->findOrFail($id));
    }
}
