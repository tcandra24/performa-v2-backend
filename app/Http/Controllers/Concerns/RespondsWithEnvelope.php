<?php

namespace App\Http\Controllers\Concerns;

trait RespondsWithEnvelope
{
    /** Bagian tetap amplop sukses, dipakai lewat ->additional(). */
    protected function ok(string $message): array
    {
        return ['success' => true, 'message' => $message];
    }
}
