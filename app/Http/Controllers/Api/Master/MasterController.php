<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MasterRequest;
use App\Http\Resources\Master\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

abstract class MasterController extends Controller
{
    use RespondsWithEnvelope;

    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /** Nama data untuk pesan, mis. "perusahaan". */
    abstract protected function label(): string;

    /**
     * Aturan validasi tambahan khusus satu master (dibaca oleh MasterRequest).
     *
     * @return array<string, array<mixed>>
     */
    public function extraRules(): array
    {
        return [];
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $items = $this->modelClass()::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->input('search').'%'))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        // additional() menjaga "links" dan "meta" paginasi tetap ada, dan menambah success/message
        return MasterResource::collection($items)
            ->additional($this->ok("Daftar {$this->label()} berhasil diambil."));
    }

    public function store(MasterRequest $request): JsonResponse
    {
        $model = $this->modelClass()::query()->create($request->validated());

        return (new MasterResource($model))
            ->additional($this->ok(ucfirst($this->label()).' berhasil dibuat.'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(string $id): MasterResource
    {
        $model = $this->modelClass()::query()->findOrFail($id);

        return (new MasterResource($model))
            ->additional($this->ok(ucfirst($this->label()).' berhasil diambil.'));
    }

    public function update(MasterRequest $request, string $id): MasterResource
    {
        $model = $this->modelClass()::query()->findOrFail($id);
        $model->update($request->validated());

        return (new MasterResource($model))
            ->additional($this->ok(ucfirst($this->label()).' berhasil diperbarui.'));
    }

    public function destroy(string $id): JsonResponse
    {
        // Jika data masih dipakai, database menolak dan penanganan error pusat menjawab 409
        $this->modelClass()::query()->findOrFail($id)->delete();

        return response()->json($this->ok(ucfirst($this->label()).' berhasil dihapus.'));
    }
}
