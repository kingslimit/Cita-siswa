{{-- Pilihan ganda (centang) disimpan sebagai name[]. Penanda {name}_present dikirim supaya "tidak ada yang dicentang"
     berbeda dari "kolom ini tidak ikut dikirim". Nilai lama yang tidak ada di daftar tetap ditampilkan. --}}
@php
    $chosen = array_map('strval', (array) old($name, $selected ?? []));
    $legacyChosen = array_values(array_diff($chosen, $options));
@endphp
<fieldset class="{{ $class ?? '' }}">
    <legend class="label">{{ $label }}</legend>
    <input type="hidden" name="{{ $name }}_present" value="1">
    <div class="flex flex-wrap gap-x-5 gap-y-1">
        @foreach ($options as $option)
            <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                <input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(in_array($option, $chosen, true)) class="size-4 rounded border-line text-brand-500">
                <span class="font-semibold">{{ $option }}</span>
            </label>
        @endforeach
        @foreach ($legacyChosen as $legacy)
            <label class="flex cursor-pointer items-center gap-2 py-1 text-sm">
                <input type="checkbox" name="{{ $name }}[]" value="{{ $legacy }}" checked class="size-4 rounded border-line text-brand-500">
                <span class="font-semibold">{{ $legacy }} <span class="badge badge-yellow">nilai lama</span></span>
            </label>
        @endforeach
    </div>
    @isset($help)<p class="help">{{ $help }}</p>@endisset
    @error($name)<p class="error">{{ $message }}</p>@enderror
    @error($name.'.*')<p class="error">{{ $message }}</p>@enderror
</fieldset>
