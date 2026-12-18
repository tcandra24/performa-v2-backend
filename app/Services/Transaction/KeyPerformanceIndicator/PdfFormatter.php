<?php

namespace App\Services\Transaction\KeyPerformanceIndicator;

/**
 * Pemformat tampilan untuk dokumen PDF penilaian (angka gaya Indonesia, warna aman).
 */
class PdfFormatter
{
    /** Angka gaya Indonesia: koma desimal, titik ribuan, tanpa nol di belakang koma. */
    public function number(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $rounded = round((float) $value, 3);

        if ($rounded == 0.0) {
            return '0';
        }

        return rtrim(rtrim(number_format($rounded, 3, ',', '.'), '0'), ',');
    }

    /** Hanya warna heks (#rgb atau #rrggbb) yang boleh masuk ke atribut style. */
    public function safeColor(?string $color): ?string
    {
        if ($color === null) {
            return null;
        }

        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color) === 1 ? $color : null;
    }

    /** Warna teks (hitam atau putih) yang terbaca di atas warna latar heks. */
    public function contrastText(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150 ? '#000000' : '#ffffff';
    }
}
