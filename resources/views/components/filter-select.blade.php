{{--
    Dropdown filter kecil yang langsung menerapkan pilihan (Figma: "Angkatan 2023 ▾").
    Filter lain di query string tetap dipertahankan.
    <x-filter-select name="status_angkatan" :value="$x" :options="[2023 => 'Angkatan 2023']" semua="Semua angkatan" label="Angkatan" />
--}}
@props(['name', 'value' => null, 'options', 'semua' => null, 'label'])

<form method="GET" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    @foreach (request()->except($name) as $kunci => $nilai)
        @if (is_scalar($nilai)) <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}"> @endif
    @endforeach
    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
    <select id="filter-{{ $name }}" name="{{ $name }}" data-auto-submit class="select-compact">
        @if ($semua) <option value="">{{ $semua }}</option> @endif
        @foreach ($options as $nilai => $teks)
            <option value="{{ $nilai }}" @selected((string) $value === (string) $nilai)>{{ $teks }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="text-xs text-brand underline">Terapkan</button></noscript>
</form>
