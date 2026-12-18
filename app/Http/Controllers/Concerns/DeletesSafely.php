<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

trait DeletesSafely
{
    /**
     * Hapus model. Jika masih dipakai tabel lain (foreign key restrict)
     * kembalikan 409, bukan error 500.
     */
    protected function deleteOrConflict(
        Model $model,
        string $message = 'Data masih dipakai dan tidak bisa dihapus.'
    ): JsonResponse {
        try {
            $model->delete();
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return response()->json(['message' => $message], 409);
            }

            throw $e;
        }

        return response()->json(null, 204);
    }
}
