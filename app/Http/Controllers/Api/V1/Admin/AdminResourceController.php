<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Dasar CRUD admin: daftar (pencarian/filter/paginasi, termasuk draft), detail, simpan, ubah,
 * hapus, dan ubah status. Controller turunan hanya mendefinisikan aturan dan bagian khususnya.
 */
abstract class AdminResourceController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** @return class-string */
    abstract protected function resource(): string;

    abstract protected function rules(?Model $record): array;

    protected function searchable(): array { return []; }
    protected function filterable(): array { return []; }
    protected function with(): array { return []; }
    protected function detailWith(): array { return $this->with(); }
    protected function counts(): array { return []; }
    /** Kunci payload yang bukan kolom tabel (nested/berkas); tidak ikut disimpan langsung. */
    protected function nested(): array { return []; }

    protected function check(array $validated, ?Model $record): void {}
    protected function prepare(array $data, ?Model $record, Request $request): array { return $data; }
    protected function saved(Model $record, array $validated, Request $request): void {}
    protected function deleting(Model $record): void {}
    protected function guardPublish(Model $record): void {}
    protected function decorate(Model $record): void {}

    // ---------------------------------------------------------------

    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,published'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $class = $this->model();

        $query = $class::query()->with($this->with())->withCount($this->counts());

        if ($request->filled('q')) {
            $term = '%' . addcslashes($request->input('q'), '%_\\') . '%';
            $query->where(function ($w) use ($term) {
                foreach ($this->searchable() as $column) {
                    $w->orWhere($column, 'like', $term);
                }
            });
        }

        foreach ($this->filterable() as $column) {
            if ($request->filled($column)) {
                $query->where($column, $request->input($column));
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $resource = $this->resource();

        return $resource::collection(
            $query->latest('id')->paginate($request->integer('per_page', 15))->withQueryString()
        );
    }

    public function show(int $id)
    {
        return $this->detail($this->model()::findOrFail($id));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(null));
        $this->check($validated, null);

        $class = $this->model();

        $record = DB::transaction(function () use ($class, $validated, $request) {
            $record = new $class();
            $record->forceFill($this->prepare(Arr::except($validated, $this->nested()), null, $request))->save();

            $this->saved($record, $validated, $request);
            $this->guardIfPublished($record);

            return $record;
        });

        return $this->detail($record)->response()->setStatusCode(201);
    }

    public function update(Request $request, int $id)
    {
        $record = $this->model()::findOrFail($id);

        $validated = $request->validate($this->rules($record));
        $this->check($validated, $record);

        DB::transaction(function () use ($record, $validated, $request) {
            $record->forceFill($this->prepare(Arr::except($validated, $this->nested()), $record, $request))->save();

            $this->saved($record, $validated, $request);
            $this->guardIfPublished($record);
        });

        return $this->detail($record);
    }

    public function destroy(int $id)
    {
        $record = $this->model()::findOrFail($id);

        $this->deleting($record);
        $record->delete();

        return response()->noContent();
    }

    public function status(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['required', 'in:draft,published']]);
        $record = $this->model()::findOrFail($id);

        if ($data['status'] === 'published') {
            $this->guardPublish($record);
        }

        $record->forceFill(['status' => $data['status']])->save();

        return $this->detail($record);
    }

    // ---------------------------------------------------------------

    protected function detail(Model $record)
    {
        $class = $this->model();
        $resource = $this->resource();

        $fresh = $class::with($this->detailWith())->withCount($this->counts())->findOrFail($record->getKey());
        $this->decorate($fresh);

        return new $resource($fresh);
    }

    private function guardIfPublished(Model $record): void
    {
        if ($record->getAttribute('status') === 'published') {
            $this->guardPublish($record->refresh());
        }
    }

    /** Aturan unik slug yang mengabaikan record sendiri. */
    protected function slugRule(string $table, ?Model $record): array
    {
        return ['sometimes', 'nullable', 'alpha_dash', 'max:160',
            \Illuminate\Validation\Rule::unique($table, 'slug')->ignore($record?->getKey())];
    }

    /** Slug otomatis hanya untuk data baru; slug kosong dianggap tidak dikirim. */
    protected function withSlug(array $data, ?Model $record, string $sourceField): array
    {
        if (array_key_exists('slug', $data) && blank($data['slug'])) {
            unset($data['slug']);
        }
        if (! isset($data['slug']) && ! $record && isset($data[$sourceField])) {
            $data['slug'] = Slug::unique($this->model(), $data[$sourceField]);
        }

        return $data;
    }

    /** Simpan berkas baru ke disk public dan hapus berkas lama pada kolom tersebut. */
    protected function replaceFile(Model $record, string $column, UploadedFile $file, string $dir): string
    {
        $new = $file->store($dir, 'public');

        if ($old = $record->getAttribute($column)) {
            Storage::disk('public')->delete($old);
        }
        $record->forceFill([$column => $new])->save();

        return $new;
    }

    protected function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
