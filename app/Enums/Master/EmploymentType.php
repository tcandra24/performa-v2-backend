<?php

namespace App\Enums\Master;

/**
 * Jenis hubungan kerja karyawan.
 * Hanya penanda (tidak memengaruhi hak akses atau perhitungan penilaian).
 */
enum EmploymentType: string
{
    case Regular = 'regular';          // karyawan biasa
    case Intern = 'intern';            // anak magang
    case Outsourcing = 'outsourcing';  // karyawan OS (alih daya)

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Karyawan',
            self::Intern => 'Magang',
            self::Outsourcing => 'Outsourcing (OS)',
        };
    }
}
