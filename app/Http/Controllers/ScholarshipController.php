<?php

namespace App\Http\Controllers;

use App\Models\MentorProfile;
use App\Models\Scholarship;
use App\Support\ScholarshipOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    public function index(Request $request): View
    {
        $q = (string) $request->query('q', '');
        $lokasi = (string) $request->query('lokasi', '');
        $kategori = $this->picked($request, 'kategori', ScholarshipOptions::KATEGORI);
        $tipe = $this->picked($request, 'tipe', ScholarshipOptions::TIPE);
        $jenjang = $this->picked($request, 'jenjang', ScholarshipOptions::LEVELS);
        $urut = $request->query('urut') === 'berakhir' ? 'berakhir' : 'biasa';

        $query = Scholarship::query();

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $like = '%'.self::escapeLike($q).'%';
                $w->where('nama', 'like', $like)
                    ->orWhere('sub', 'like', $like)
                    ->orWhere('lokasi', 'like', $like);
            });
        }
        if ($lokasi !== '') {
            $query->where('lokasi', 'like', '%'.self::escapeLike($lokasi).'%');
        }
        // Centang dalam satu kelompok = salah satu cocok (atau). Antar kelompok = harus cocok semuanya (dan).
        if ($kategori !== []) {
            $query->whereIn('kategori', $kategori);
        }
        if ($tipe !== []) {
            $query->whereIn('tipe', $tipe);
        }

        if ($urut === 'berakhir') {
            // Yang berakhir paling dekat dulu. Yang tanpa tanggal (dibuka terus) di paling bawah.
            $query->orderByRaw('ends_on is null')->orderBy('ends_on')->orderBy('id');
        } else {
            $query->orderBy('id');
        }

        $scholarships = $query->get();

        // Jenjang dicocokkan per nilai (bukan potongan teks), jadi "S1" tidak ikut mengenai teks lain.
        // Jumlah beasiswa kecil dan daftarnya memang tidak dipecah halaman.
        if ($jenjang !== []) {
            $scholarships = $scholarships
                ->filter(fn (Scholarship $s) => array_intersect($jenjang, $s->levelTokens()) !== [])
                ->values();
        }

        return view('find-scholarship', [
            'scholarships' => $scholarships,
            'q' => $q,
            'lokasi' => $lokasi,
            'kategori' => $kategori,
            'tipe' => $tipe,
            'jenjang' => $jenjang,
            'urut' => $urut,
            'filtering' => $q !== '' || $lokasi !== '' || $kategori !== [] || $tipe !== [] || $jenjang !== [] || $urut !== 'biasa',
        ]);
    }

    /**
     * Nilai centang yang dikirim dari form, hanya yang termasuk pilihan resmi.
     * Menerima juga satu nilai biasa (?kategori=Pemerintah) supaya tautan lama tetap jalan.
     *
     * @param  list<string>  $allowed
     * @return list<string>
     */
    private function picked(Request $request, string $key, array $allowed): array
    {
        $sent = array_filter(Arr::wrap($request->query($key)), 'is_string');

        return array_values(array_intersect($allowed, $sent));
    }

    public function show(int $id): View
    {
        $scholarship = Scholarship::findOrFail($id); // ID tidak ada atau sudah berakhir = 404

        return view('find-scholarship-detail', [
            's' => $scholarship,
            // Alumni yang pernah mendapat beasiswa ini (ditautkan admin). Alumni yang disembunyikan tidak ikut.
            'alumni' => $scholarship->alumni()->get(['mentor_profiles.id', 'mentor_profiles.nama', 'mentor_profiles.tipe']),
            'mentors' => MentorProfile::available()->orderBy('nama')->get(['id', 'nama', 'is_sample']),
            'mySubmissions' => auth()->user()->submissions()->latest()->get(),
        ]);
    }

    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
