{{--
    Donut beberapa segmen (mis. status data ajuan).
    <x-chart.donut :segments="[['value' => 12, 'color' => '#012dfe'], ['value' => 2, 'color' => '#aa7408']]" />
    Opsi: cap="butt" untuk segmen datar dengan pemisah tipis (mis. Sebaran peminatan).
--}}
@props(['segments', 'size' => 144, 'stroke' => 16, 'track' => '#eef0f5', 'gap' => 4, 'cap' => 'round'])

@php
    $r = ($size - $stroke) / 2;
    $keliling = 2 * M_PI * $r;
    $total = array_sum(array_column($segments, 'value'));
    $terisi = array_values(array_filter($segments, fn ($s) => $s['value'] > 0));
    // Jarak antarsegmen hanya kalau segmennya lebih dari satu; ujung bulat butuh tambahan selebar stroke.
    $jarak = count($terisi) > 1 ? $gap + ($cap === 'round' ? $stroke : 0) : 0;
    $offset = 0;
@endphp

<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}" aria-hidden="true" {{ $attributes }}>
    <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="{{ $track }}" stroke-width="{{ $stroke }}" />
    @if ($total > 0)
        <g transform="rotate(-90 {{ $size / 2 }} {{ $size / 2 }})">
            @foreach ($terisi as $segmen)
                @php($panjang = $keliling * $segmen['value'] / $total)
                <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="{{ $segmen['color'] }}"
                    stroke-width="{{ $stroke }}" stroke-linecap="{{ $cap }}"
                    stroke-dasharray="{{ max(0.01, $panjang - $jarak) }} {{ $keliling }}" stroke-dashoffset="{{ -($offset + $jarak / 2) }}" />
                @php($offset += $panjang)
            @endforeach
        </g>
    @endif
</svg>
