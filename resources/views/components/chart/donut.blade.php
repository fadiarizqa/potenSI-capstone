@props(['segments', 'size' => 144, 'stroke' => 16, 'track' => '#eef0f5', 'gap' => 4, 'cap' => 'round'])

@php
    $r = ($size - $stroke) / 2;
    $keliling = 2 * M_PI * $r;
    $total = array_sum(array_column($segments, 'value'));
    $terisi = array_values(array_filter($segments, fn ($s) => $s['value'] > 0));
    $jarak = count($terisi) > 1 ? $gap + ($cap === 'round' ? $stroke : 0) : 0;
    $offset = 0;
@endphp

<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}" aria-hidden="true" {{ $attributes }}>
    {{-- Segmen dengan kunci 'tip' menampilkan tooltip saat disorot (lihat data-tip di app.js). --}}
    <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="{{ $track }}" stroke-width="{{ $stroke }}" />
    @if ($total > 0)
        <g transform="rotate(-90 {{ $size / 2 }} {{ $size / 2 }})">
            @foreach ($terisi as $segmen)
                @php($panjang = $keliling * $segmen['value'] / $total)
                <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="{{ $segmen['color'] }}"
                    stroke-width="{{ $stroke }}" stroke-linecap="{{ $cap }}"
                    stroke-dasharray="{{ max(0.01, $panjang - $jarak) }} {{ $keliling }}" class="grafik-isi" style="--keliling: {{ $keliling }}" stroke-dashoffset="{{ -($offset + $jarak / 2) }}"
                    @isset($segmen['tip']) data-tip="{{ $segmen['tip'] }}" data-tip-warna="{{ $segmen['color'] }}" @endisset />
                @php($offset += $panjang)
            @endforeach
        </g>
    @endif
</svg>
