<?php

namespace App\Support;

class Csv
{
    /**
     * Karakter awal yang dapat membuat aplikasi spreadsheet menafsirkan sel sebagai formula.
     *
     * @var array<int, string>
     */
    protected const FORMULA_TRIGGERS = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Netralkan nilai teks yang berpotensi dieksekusi sebagai formula saat CSV dibuka.
     *
     * Nilai numerik dibiarkan apa adanya agar nominal negatif tetap terbaca sebagai angka.
     *
     * @param  mixed  $value
     * @return mixed
     */
    public static function safe($value)
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $string = (string) $value;

        if ($string === '') {
            return $string;
        }

        if (in_array($string[0], self::FORMULA_TRIGGERS, true)) {
            return "'" . $string;
        }

        return $string;
    }

    /**
     * Tulis satu baris CSV dengan nilai yang sudah dinetralkan.
     *
     * @param  resource  $handle
     * @param  array<int, mixed>  $values
     */
    public static function put($handle, array $values): void
    {
        fputcsv($handle, array_map([self::class, 'safe'], $values));
    }
}
