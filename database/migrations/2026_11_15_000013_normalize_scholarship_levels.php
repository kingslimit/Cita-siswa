<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Jenjang sekarang berupa pilihan centang (SD, SMP, SMA, D3, S1, S2, S3) yang disimpan "S1,S2,S3".
 * Data lama berbentuk "S1/S2/S3" atau "S2/S3" dirapikan ke format baru.
 * Nilai yang tidak dikenal (mis. "University") sengaja TIDAK diubah, supaya tidak ada tebakan.
 */
return new class extends Migration
{
    private const LEVELS = ['SD', 'SMP', 'SMA', 'D3', 'S1', 'S2', 'S3'];

    public function up(): void
    {
        foreach (DB::table('scholarships')->whereNotNull('level')->get(['id', 'level']) as $row) {
            $tokens = array_values(array_unique(preg_split('/\s*[,\/]\s*/', trim($row->level), -1, PREG_SPLIT_NO_EMPTY) ?: []));

            if ($tokens === [] || array_diff($tokens, self::LEVELS) !== []) {
                continue; // ada nilai tidak dikenal: biarkan apa adanya
            }

            $ordered = array_values(array_filter(self::LEVELS, fn ($l) => in_array($l, $tokens, true)));
            $new = implode(',', $ordered);

            if ($new !== $row->level) {
                DB::table('scholarships')->where('id', $row->id)->update(['level' => $new]);
            }
        }
    }

    public function down(): void
    {
        // Format lama tidak bisa dipulihkan dengan pasti. Format baru tetap terbaca oleh aplikasi lama sebagai teks.
    }
};
