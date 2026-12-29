<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Catat otomatis setiap data dibuat, diubah, dan dihapus. */
trait Auditable
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            // rahasia dan kolom teknis tidak pernah dicatat
            ->logExcept(['password', 'remember_token', 'created_at', 'updated_at', 'deleted_at', 'email_verified_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** Simpan nama objek saat kejadian (tetap terbaca walau datanya kelak dihapus) dan alamat IP. */
    public function tapActivity(Activity $activity, string $eventName): void
    {
        $properties = collect($activity->properties);

        // label yang sudah diisi (mis. "Izin role admin") dipertahankan
        if (! $properties->has('label')) {
            $properties->put('label', $this->auditLabel());
        }

        $activity->properties = $properties->put('ip', request()->ip());
    }

    public function auditLabel(): string
    {
        $label = $this->getAttribute('name') ?? $this->getAttribute('title');

        // penempatan, penilaian, dsb. tidak punya nama sendiri: pakai nama karyawannya
        if (! $label && method_exists($this, 'employee')) {
            $label = $this->employee?->name;
        }

        return (string) ($label ?: '#'.substr((string) $this->getKey(), -8));
    }
}
