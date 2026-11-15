{{-- Filter Cari Beasiswa. Dikirim lewat tombol "Terapkan" (tanpa JavaScript, ringan untuk HP). --}}
@php
    use App\Support\ScholarshipOptions;
@endphp
<form action="/find-scholarship" method="GET" class="card card-pad space-y-5">
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="sm:col-span-2">
            <label for="q" class="label">Cari</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="Nama beasiswa atau penyelenggara" class="input" autocomplete="off">
        </div>
        <div>
            <label for="lokasi" class="label">Lokasi</label>
            <input id="lokasi" name="lokasi" value="{{ $lokasi }}" placeholder="Contoh: Indonesia" class="input" autocomplete="off">
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <fieldset>
            <legend class="label">Jenjang</legend>
            <div class="grid grid-cols-2 gap-x-3">
                @foreach (ScholarshipOptions::LEVELS as $option)
                    <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                        <input type="checkbox" name="jenjang[]" value="{{ $option }}" @checked(in_array($option, $jenjang, true)) class="size-4 rounded border-line text-brand-500">
                        <span class="font-semibold">{{ $option }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <fieldset>
            <legend class="label">Tipe</legend>
            @foreach (ScholarshipOptions::TIPE as $option)
                <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                    <input type="checkbox" name="tipe[]" value="{{ $option }}" @checked(in_array($option, $tipe, true)) class="size-4 rounded border-line text-brand-500">
                    <span class="font-semibold">{{ $option }}</span>
                </label>
            @endforeach
        </fieldset>

        <fieldset>
            <legend class="label">Kategori</legend>
            @foreach (ScholarshipOptions::KATEGORI as $option)
                <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                    <input type="checkbox" name="kategori[]" value="{{ $option }}" @checked(in_array($option, $kategori, true)) class="size-4 rounded border-line text-brand-500">
                    <span class="font-semibold">{{ $option }}</span>
                </label>
            @endforeach
        </fieldset>

        <fieldset>
            <legend class="label">Urutkan</legend>
            <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                <input type="radio" name="urut" value="biasa" @checked($urut === 'biasa') class="size-4 border-line text-brand-500">
                <span class="font-semibold">Urutan biasa</span>
            </label>
            <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                <input type="radio" name="urut" value="berakhir" @checked($urut === 'berakhir') class="size-4 border-line text-brand-500">
                <span class="font-semibold">Berakhir paling dekat dulu</span>
            </label>
            <p class="help">Yang belum ada tanggal berakhirnya ada di paling bawah.</p>
        </fieldset>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <button type="submit" class="btn btn-primary">Terapkan</button>
        @if ($filtering)
            <a href="/find-scholarship" class="link text-sm">Hapus filter</a>
        @endif
        <p class="text-sm text-muted">{{ $count }} beasiswa ditemukan</p>
    </div>
</form>
