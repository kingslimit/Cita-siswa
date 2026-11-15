<?php

namespace App\Support;

/**
 * Pilihan tetap beasiswa. Satu sumber untuk form admin dan filter siswa, supaya keduanya selalu sama
 * dan data tidak bergeser karena salah ketik.
 */
class ScholarshipOptions
{
    public const KATEGORI = ['Pemerintah', 'Swasta', 'Internasional'];

    public const TIPE = ['Full Pay', 'Partial'];

    /** Urutan ini juga urutan tampil (dari jenjang paling awal). */
    public const LEVELS = ['SD', 'SMP', 'SMA', 'D3', 'S1', 'S2', 'S3'];

    /**
     * Pecah isi kolom jenjang jadi daftar. Menerima format baru ("S1,S2") dan format lama ("S1/S2/S3").
     * Nilai yang tidak dikenal (mis. "University") tetap dipertahankan, tidak dibuang.
     *
     * @return list<string>
     */
    public static function levelTokens(?string $value): array
    {
        $parts = preg_split('/\s*[,\/]\s*/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique($parts));
    }

    /** Gabungkan jadi satu teks tersimpan: "SMA,S1". Yang dikenal diurutkan menurut LEVELS, sisanya menyusul. */
    public static function normalizeLevel(?string $value): ?string
    {
        $tokens = self::levelTokens($value);
        if ($tokens === []) {
            return null;
        }

        $known = array_values(array_filter(self::LEVELS, fn (string $l) => in_array($l, $tokens, true)));
        $unknown = array_values(array_filter($tokens, fn (string $t) => ! in_array($t, self::LEVELS, true)));

        return implode(',', [...$known, ...$unknown]);
    }
}
