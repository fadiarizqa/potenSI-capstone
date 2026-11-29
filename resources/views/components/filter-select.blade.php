@props(['name', 'value' => null, 'options', 'semua' => null, 'label', 'penuh' => false])

<form method="GET" {{ $attributes->merge(['class' => $penuh ? 'min-w-0' : 'shrink-0']) }}>
    @foreach (request()->except($name) as $kunci => $nilai)
        @if (is_scalar($nilai)) <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}"> @endif
    @endforeach
    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
    <select id="filter-{{ $name }}" name="{{ $name }}" data-auto-submit @class(['select-compact', 'w-full max-w-full' => $penuh])>
        @if ($semua) <option value="">{{ $semua }}</option> @endif
        @foreach ($options as $nilai => $teks)
            <option value="{{ $nilai }}" @selected((string) $value === (string) $nilai)>{{ $teks }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="text-xs text-brand underline">Terapkan</button></noscript>
</form>
