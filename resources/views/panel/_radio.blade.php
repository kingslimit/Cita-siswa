{{-- Pilihan tunggal (radio). Nilai lama yang tidak ada di daftar tetap ditampilkan supaya tidak hilang diam-diam. --}}
@php
    $current = (string) old($name, $value ?? '');
    $legacy = ($current !== '' && ! in_array($current, $options, true)) ? $current : null;
@endphp
<fieldset class="{{ $class ?? '' }}">
    <legend class="label">{{ $label }}</legend>
    <div class="flex flex-wrap gap-x-5 gap-y-1">
        @foreach ($options as $option)
            <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                <input type="radio" name="{{ $name }}" value="{{ $option }}" @checked($current === $option) class="size-4 border-line text-brand-500">
                <span class="font-semibold">{{ $option }}</span>
            </label>
        @endforeach
        @if ($legacy !== null)
            <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                <input type="radio" name="{{ $name }}" value="{{ $legacy }}" checked class="size-4 border-line text-brand-500">
                <span class="font-semibold">{{ $legacy }} <span class="badge badge-yellow">nilai lama</span></span>
            </label>
        @endif
        <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
            <input type="radio" name="{{ $name }}" value="" @checked($current === '') class="size-4 border-line text-brand-500">
            <span class="text-muted">Belum diisi</span>
        </label>
    </div>
    @isset($help)<p class="help">{{ $help }}</p>@endisset
    @error($name)<p class="error">{{ $message }}</p>@enderror
</fieldset>
