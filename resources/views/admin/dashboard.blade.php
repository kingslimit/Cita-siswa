@extends('panel.layout')
@section('title', 'Dashboard admin')

@section('content')
<h1 class="h2">Dashboard admin</h1>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    @foreach ([['Siswa', $students, '/admin/students'], ['Mentor', $mentors, '/admin/mentors'], ['Beasiswa', $scholarships, '/admin/scholarships'], ['Lomba', $competitions, '/admin/competitions'], ['Pengajuan menunggu', $pending, null]] as [$label, $count, $href])
        <div class="card card-pad">
            <p class="text-sm text-muted">{{ $label }}</p>
            <p class="text-3xl font-extrabold">{{ $count }}</p>
            @if ($href)<a href="{{ $href }}" class="link text-xs">Kelola &rarr;</a>@endif
        </div>
    @endforeach
</div>
<p class="help">Angka beasiswa, lomba, dan mentor tidak menghitung data contoh.</p>

@if ($expiredScholarships > 0 || $expiredCompetitions > 0)
    <div class="notice notice-warn">
        <p class="font-semibold">Sudah berakhir dan tidak tampil lagi ke siswa:</p>
        <ul class="mt-1 list-disc pl-5">
            @if ($expiredScholarships > 0)
                <li>{{ $expiredScholarships }} beasiswa. <a href="{{ route('admin.scholarships.index', ['berakhir' => 1]) }}" class="font-semibold underline">Lihat daftarnya</a></li>
            @endif
            @if ($expiredCompetitions > 0)
                <li>{{ $expiredCompetitions }} lomba. <a href="{{ route('admin.competitions.index', ['berakhir' => 1]) }}" class="font-semibold underline">Lihat daftarnya</a></li>
            @endif
        </ul>
        <p class="mt-1 text-sm">Kalau penyelenggara memperpanjang tenggat, ubah tanggal berakhirnya di halaman edit. Langsung tampil lagi ke siswa.</p>
    </div>
@endif

@if ($samples > 0)
    <div class="notice notice-warn">
        Masih ada {{ $samples }} data contoh yang tampil ke siswa.
        <a href="{{ route('admin.samples') }}" class="font-semibold underline">Sembunyikan atau hapus sebelum peluncuran</a>
    </div>
@endif
@endsection
