<?php

namespace Database\Seeders;

use App\Models\Scholarship;
use App\Support\ScholarshipOptions;
use Illuminate\Database\Seeder;

class ScholarshipSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require __DIR__.'/data/scholarships.php' as $row) {
            // Jenjang disimpan dalam format baru ("S1,S2,S3"); nilai tak dikenal tidak diubah.
            $row['level'] = ScholarshipOptions::normalizeLevel($row['level'] ?? null);
            Scholarship::updateOrCreate(['nama' => $row['nama']], $row + ['is_sample' => true]);
        }
    }
}
