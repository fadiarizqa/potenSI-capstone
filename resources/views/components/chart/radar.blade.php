{{--
    Radar chart (Hard Skill / Soft Skill), gaya dari Figma:
    grid #E3E5E8, profil navy (isi 18%), target abu-abu putus-putus.
    <x-chart.radar :labels="[...]" :profil="[...]" :target="[...] (opsional)" :max="5" />
--}}
@props(['labels', 'profil', 'target' => null, 'max' => 5])

@php
    $w = 408;
    $h = 292;
    $cx = $w / 2;
    $cy = 146;
    $radius = 100;
    $n = count($labels);

    // Titik ke-i pada jarak (0–1) dari pusat, mulai dari atas, searah jarum jam.
    $titik = function (int $i, float $jarak) use ($cx, $cy, $radius, $n): array {
        $sudut = -M_PI / 2 + 2 * M_PI * $i / $n;

        return [$cx + cos($sudut) * $radius * $jarak, $cy + sin($sudut) * $radius * $jarak];
    };
    $poligon = fn (array $nilai) => collect($nilai)
        ->map(fn ($v, $i) => implode(',', array_map(fn ($x) => round($x, 2), $titik($i, $v / $max))))
        ->implode(' ');
@endphp

<svg viewBox="0 0 {{ $w }} {{ $h }}" class="h-auto w-full max-w-[408px]" role="img"
    aria-label="Radar: {{ collect($labels)->map(fn ($l, $i) => "$l {$profil[$i]}".($target ? " dari target {$target[$i]}" : ''))->implode(', ') }}" {{ $attributes }}>
    {{-- Grid: segi-n bertingkat + jari-jari --}}
    @for ($level = 1; $level <= $max; $level++)
        <polygon points="{{ $poligon(array_fill(0, $n, $level)) }}" fill="none" stroke="#e3e5e8" stroke-width="0.97" />
    @endfor
    @for ($i = 0; $i < $n; $i++)
        @php
            [$x, $y] = $titik($i, 1);
        @endphp
        <line x1="{{ $cx }}" y1="{{ $cy }}" x2="{{ $x }}" y2="{{ $y }}" stroke="#e3e5e8" stroke-width="0.97" />
    @endfor

    @if ($target)
        <polygon points="{{ $poligon($target) }}" fill="none" stroke="#8b93a3" stroke-width="1.94" stroke-dasharray="5 4" />
    @endif
    <polygon points="{{ $poligon($profil) }}" fill="#1b2a4e" fill-opacity="0.18" stroke="#1b2a4e" stroke-width="1.94" stroke-linejoin="round" />

    {{-- Label di luar tiap sudut --}}
    @foreach ($labels as $i => $label)
        @php
            // Label atas/bawah rata tengah; label kiri/kanan menempel di luar sudutnya.
            [$vx, $vy] = $titik($i, 1);
            $samping = abs($vx - $cx) > 1;
            $x = $samping ? $vx + ($vx > $cx ? 8 : -8) : $cx;
            $y = $samping ? $vy + 4 : ($vy < $cy ? $vy - 10 : $vy + 20);
            $anchor = ! $samping ? 'middle' : ($vx > $cx ? 'start' : 'end');
        @endphp
        @php
            // Label panjang dipecah jadi maks. 2 baris (~16 karakter), sisanya diberi "…".
            $baris = explode("\n", wordwrap($label, 16, "\n", true));
            if (count($baris) > 2) {
                $baris = [$baris[0], \Illuminate\Support\Str::limit(implode(' ', array_slice($baris, 1)), 15)];
            }
            // Label di atas: geser ke atas sebanyak baris tambahan.
            $yAwal = (! $samping && $vy < $cy) ? $y - 13 * (count($baris) - 1) : ($samping ? $y - 6.5 * (count($baris) - 1) : $y);
        @endphp
        <text x="{{ $x }}" y="{{ $yAwal }}" text-anchor="{{ $anchor }}" class="fill-muted text-[12px] font-medium">
            <title>{{ $label }}</title>
            @foreach ($baris as $i => $b)
                <tspan x="{{ $x }}" dy="{{ $i === 0 ? 0 : 13 }}">{{ $b }}</tspan>
            @endforeach
        </text>
    @endforeach
</svg>
