@extends('panel.layout')
@section('title', $item->exists ? 'Edit beasiswa' : 'Tambah beasiswa')

@section('content')
<div class="max-w-4xl space-y-4">
    <h1 class="h2">{{ $item->exists ? 'Edit beasiswa' : 'Tambah beasiswa' }}</h1>

    <form action="{{ $item->exists ? route('admin.scholarships.update', $item->id) : route('admin.scholarships.store') }}" method="POST" class="card card-pad space-y-6">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <section class="space-y-4">
            <h2 class="h3">Info utama</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                @include('panel._field', ['name' => 'nama', 'label' => 'Nama beasiswa', 'value' => $item->nama, 'required' => true])
                @include('panel._field', ['name' => 'sub', 'label' => 'Keterangan singkat di bawah nama', 'value' => $item->sub, 'help' => 'Tampil di bawah nama pada kartu beasiswa.'])
                @include('panel._field', ['name' => 'website', 'label' => 'Link resmi penyelenggara', 'value' => $item->website, 'placeholder' => 'https://...', 'help' => 'Tombol Apply Now mengarah ke sini. Pendaftaran tetap di situs resmi.'])
                @include('panel._field', ['name' => 'last_checked_at', 'label' => 'Terakhir dicek ke situs resmi', 'type' => 'date', 'value' => $item->last_checked_at?->format('Y-m-d')])
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="h3">Jenis beasiswa</h2>
            <p class="help">Pilihan ini juga dipakai sebagai filter di halaman Cari Beasiswa siswa.</p>
            @include('panel._radio', ['name' => 'kategori', 'label' => 'Kategori', 'options' => \App\Support\ScholarshipOptions::KATEGORI, 'value' => $item->kategori])
            @include('panel._radio', ['name' => 'tipe', 'label' => 'Tipe', 'options' => \App\Support\ScholarshipOptions::TIPE, 'value' => $item->tipe, 'help' => 'Isi sesuai keterangan di situs resmi. Jangan menulis "gratis" atau janji lolos kecuali sudah dipastikan di sana.'])
            @include('panel._checkgroup', ['name' => 'level', 'label' => 'Jenjang (boleh lebih dari satu)', 'options' => \App\Support\ScholarshipOptions::LEVELS, 'selected' => $item->levelTokens()])
            @include('panel._field', ['name' => 'lokasi', 'label' => 'Lokasi', 'value' => $item->lokasi, 'class' => 'sm:max-w-md'])
        </section>

        <section class="space-y-4">
            <h2 class="h3">Jadwal</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                @include('panel._field', ['name' => 'ends_on', 'label' => 'Tanggal berakhir', 'type' => 'date', 'value' => $item->ends_on?->format('Y-m-d'), 'help' => 'Setelah tanggal ini lewat, beasiswa otomatis hilang dari halaman siswa. Kosongkan kalau dibuka sepanjang tahun atau belum pasti.'])
                @include('panel._field', ['name' => 'deadline', 'label' => 'Catatan jadwal (teks)', 'value' => $item->deadline, 'help' => 'Hanya catatan yang tampil di detail, misalnya "Dibuka tiap tahun". Tidak menyembunyikan beasiswa. Arahkan siswa cek jadwal di situs resmi.'])
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="h3">Info penyelenggara <span class="text-sm font-normal text-muted">(boleh dikosongkan)</span></h2>
            <div class="grid sm:grid-cols-2 gap-4">
                @include('panel._field', ['name' => 'founded', 'label' => 'Berdiri', 'value' => $item->founded])
                @include('panel._field', ['name' => 'org_type', 'label' => 'Jenis lembaga', 'value' => $item->org_type])
                @include('panel._field', ['name' => 'size', 'label' => 'Ukuran lembaga', 'value' => $item->size])
                @include('panel._field', ['name' => 'phone', 'label' => 'Telepon', 'value' => $item->phone])
                @include('panel._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $item->email])
                @include('panel._field', ['name' => 'logo_text', 'label' => 'Teks logo (1 sampai 3 huruf)', 'value' => $item->logo_text, 'help' => 'Kosongkan untuk otomatis memakai huruf awal nama. Warna logo dipilih otomatis.'])
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="h3">Penjelasan</h2>
            @include('panel._field', ['name' => 'desc', 'label' => 'Deskripsi singkat', 'type' => 'textarea', 'value' => $item->desc])
            @include('panel._field', ['name' => 'requirements', 'label' => 'Persyaratan umum (pisahkan dengan koma)', 'type' => 'textarea', 'value' => $item->requirements, 'help' => 'Contoh: IPK minimal 3.00, aktif organisasi. Selalu arahkan ke sumber resmi untuk syarat lengkap.'])
        </section>

        <div class="space-y-3 pt-2">
            @include('panel._check', ['name' => 'is_visible', 'label' => 'Tampil ke siswa', 'checked' => $item->is_visible])
            @include('panel._check', ['name' => 'is_sample', 'label' => 'Tandai sebagai data contoh', 'checked' => $item->is_sample, 'help' => 'Hilangkan centang kalau isinya sudah data asli.'])
        </div>

        @if ($item->exists && $linkedAlumni->isNotEmpty())
            <section class="space-y-2 rounded-xl bg-brand-50 p-4 text-sm">
                <h2 class="font-extrabold">Alumni yang terhubung ke beasiswa ini</h2>
                <ul class="list-disc pl-5">
                    @foreach ($linkedAlumni as $person)
                        <li><a href="{{ route('admin.mentors.edit', $person->id) }}" class="link">{{ $person->nama }}</a>@if (! $person->is_visible) <span class="badge badge-gray">disembunyikan</span>@endif</li>
                    @endforeach
                </ul>
                <p class="help">Penautan diatur dari halaman Edit alumni (mentor).</p>
            </section>
        @endif

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ route('admin.scholarships.index') }}" class="btn btn-line">Batal</a>
        </div>
    </form>
</div>
@endsection
