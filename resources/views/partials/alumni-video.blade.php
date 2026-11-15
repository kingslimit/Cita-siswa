{{-- Video alumni: kotak polos dulu. Video YouTube baru dimuat setelah tombol diketuk (lihat resources/js/app.js). --}}
<article class="card overflow-hidden">
    <div class="relative aspect-video bg-brand-50" data-video-box>
        <button type="button"
                data-video-id="{{ $m->youtube }}"
                data-video-title="Video cerita {{ $m->nama }}"
                class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-brand-600 transition-colors hover:bg-brand-100"
                aria-label="Putar video cerita {{ $m->nama }}">
            <span class="flex size-14 items-center justify-center rounded-full bg-brand-500 text-white shadow-lg">
                <svg viewBox="0 0 24 24" fill="currentColor" class="ml-0.5 size-6" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            </span>
            <span class="text-sm font-bold">Putar video</span>
        </button>
    </div>
    <div class="card-pad space-y-1">
        <h3 class="font-extrabold leading-snug">{{ $m->nama }}</h3>
        @if ($m->scholarshipNames() !== '')<p class="text-sm text-muted"><span class="font-bold">Beasiswa:</span> {{ $m->scholarshipNames() }}</p>@endif
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-sm">
            <a href="/alumni/{{ $m->id }}" class="link font-bold">Kenalan dengan {{ $m->nama }} &rarr;</a>
            {{-- Cadangan kalau JavaScript mati atau pemutar tidak mau tampil. --}}
            <a href="https://www.youtube.com/watch?v={{ $m->youtube }}" target="_blank" rel="noopener" class="link">Tonton di YouTube</a>
        </div>
    </div>
</article>
