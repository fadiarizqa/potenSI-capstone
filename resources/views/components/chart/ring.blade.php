@props(['value', 'size' => 144, 'stroke' => 10, 'track' => '#eef0f5', 'color' => '#012dfe'])

@php
    $r = ($size - $stroke) / 2;
    $keliling = 2 * M_PI * $r;
    $isi = $keliling * max(0, min(100, $value)) / 100;
@endphp

<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}" aria-hidden="true" {{ $attributes }}>
    <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="{{ $track }}" stroke-width="{{ $stroke }}" />
    @if ($isi > 0)
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="{{ $color }}" stroke-width="{{ $stroke }}"
            stroke-linecap="round" stroke-dasharray="{{ $isi }} {{ $keliling }}" class="grafik-isi" style="--keliling: {{ $keliling }}" transform="rotate(-90 {{ $size / 2 }} {{ $size / 2 }})" />
    @endif
</svg>
