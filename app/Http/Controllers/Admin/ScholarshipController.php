<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ScholarshipController as PublicScholarshipController;
use App\Models\MentorProfile;
use App\Models\Scholarship;
use App\Support\ScholarshipOptions;
use App\Support\Url;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $onlyExpired = $request->boolean('berakhir');

        $items = Scholarship::withoutGlobalScopes()
            ->when($q !== '', fn ($w) => $w->where('nama', 'like', '%'.PublicScholarshipController::escapeLike($q).'%'))
            ->when($onlyExpired, fn ($w) => $w->expired())
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.scholarships.index', ['items' => $items, 'q' => $q, 'onlyExpired' => $onlyExpired]);
    }

    public function create(): View
    {
        return view('admin.scholarships.form', [
            'item' => new Scholarship(['is_visible' => true]),
            'linkedAlumni' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Scholarship::create($this->validated($request, null));

        return redirect()->route('admin.scholarships.index')->with('status', 'Beasiswa ditambahkan.');
    }

    public function edit(int $scholarship): View
    {
        $item = Scholarship::withoutGlobalScopes()->findOrFail($scholarship);

        return view('admin.scholarships.form', [
            'item' => $item,
            // Alumni yang ditautkan, termasuk yang disembunyikan (admin perlu melihat semuanya).
            'linkedAlumni' => MentorProfile::withoutGlobalScopes()
                ->whereIn('id', DB::table('mentor_profile_scholarship')->where('scholarship_id', $item->id)->pluck('mentor_profile_id'))
                ->orderBy('nama')->get(['id', 'nama', 'is_visible']),
        ]);
    }

    public function update(Request $request, int $scholarship): RedirectResponse
    {
        $item = Scholarship::withoutGlobalScopes()->findOrFail($scholarship);
        $item->update($this->validated($request, $item));

        return redirect()->route('admin.scholarships.index')->with('status', 'Perubahan tersimpan.');
    }

    public function destroy(int $scholarship): RedirectResponse
    {
        Scholarship::withoutGlobalScopes()->findOrFail($scholarship)->delete();

        return redirect()->route('admin.scholarships.index')->with('status', 'Beasiswa dihapus.');
    }

    /**
     * Pilihan tetap (kategori, tipe, jenjang) hanya menerima nilai resmi. Nilai lama yang sudah tersimpan di data ini
     * tetap boleh dikirim ulang, supaya menyimpan perubahan lain tidak gagal gara-gara data lama.
     */
    private function validated(Request $request, ?Scholarship $item): array
    {
        $oldKategori = $item?->kategori;
        $oldTipe = $item?->tipe;
        $oldLevels = $item ? $item->levelTokens() : [];

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'sub' => ['nullable', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', Rule::in(array_filter([...ScholarshipOptions::KATEGORI, $oldKategori]))],
            'tipe' => ['nullable', 'string', Rule::in(array_filter([...ScholarshipOptions::TIPE, $oldTipe]))],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'deadline' => ['nullable', 'string', 'max:255'],
            'ends_on' => ['nullable', 'date'],
            'level' => ['nullable', 'array'],
            'level.*' => ['string', Rule::in([...ScholarshipOptions::LEVELS, ...$oldLevels])],
            'logo_text' => ['nullable', 'string', 'max:10'],
            'founded' => ['nullable', 'string', 'max:255'],
            'org_type' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255', function ($attr, $value, $fail) {
                if (filled($value) && Url::official($value) === null) {
                    $fail('Link resmi harus berupa alamat web (http atau https).');
                }
            }],
            'desc' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'last_checked_at' => ['nullable', 'date'],
        ]);

        // Jenjang disimpan sebagai "S1,S2". Hanya diubah kalau kolomnya memang ikut dikirim dari form.
        if ($request->has('level_present')) {
            $data['level'] = ScholarshipOptions::normalizeLevel(implode(',', $data['level'] ?? []));
        } else {
            unset($data['level']);
        }

        $data['website'] = Url::official($data['website'] ?? null);
        $data['is_visible'] = $request->boolean('is_visible');
        // Data yang diisi lewat halaman admin dianggap data asli, bukan contoh.
        $data['is_sample'] = $request->boolean('is_sample');

        return $data;
    }
}
