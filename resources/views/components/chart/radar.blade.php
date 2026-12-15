@props(['labels', 'profil', 'target' => null, 'max' => 5, 'labelProfil' => 'Skor kamu', 'labelTarget' => 'Kebutuhan (bobot relatif)'])

@php
    $w = 408;
    $h = 292;
    $cx = $w / 2;
    $cy = 146;
    $radius = 100;
    $n = count($labels);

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

    {{-- Titik tiap sumbu: sorot atau ketuk untuk melihat skor dan kebutuhan job profile. --}}
    @foreach ($labels as $i => $label)
        @php
            [$px, $py] = $titik($i, $profil[$i] / $max);
            $tip = $label."\n".$labelProfil.': '.round($profil[$i] / $max * 100).'%'
                .($target ? "\n".$labelTarget.': '.round($target[$i] / $max * 100).'%' : '');
        @endphp
        <g class="titik-radar" tabindex="0" data-tip="{{ $tip }}" aria-label="{{ str_replace("\n", ', ', $tip) }}">
            <circle cx="{{ $px }}" cy="{{ $py }}" r="14" fill="transparent" />
            <circle cx="{{ $px }}" cy="{{ $py }}" r="3.5" fill="#1b2a4e" stroke="#fff" stroke-width="1.5" class="titik-radar-isi" />
        </g>
    @endforeach

    @foreach ($labels as $i => $label)
        @php
            [$vx, $vy] = $titik($i, 1);
            $samping = abs($vx - $cx) > 1;
            $x = $samping ? $vx + ($vx > $cx ? 8 : -8) : $cx;
            $y = $samping ? $vy + 4 : ($vy < $cy ? $vy - 10 : $vy + 20);
            $anchor = ! $samping ? 'middle' : ($vx > $cx ? 'start' : 'end');
        @endphp
        @php
            $baris = explode("\n", wordwrap($label, 16, "\n", true));
            if (count($baris) > 2) {
                $baris = [$baris[0], \Illuminate\Support\Str::limit(implode(' ', array_slice($baris, 1)), 15)];
            }
            $yAwal = (! $samping && $vy < $cy) ? $y - 13 * (count($baris) - 1) : ($samping ? $y - 6.5 * (count($baris) - 1) : $y);
        @endphp
        @php
            $tipLabel = $label."\n".$labelProfil.': '.round($profil[$i] / $max * 100).'%'
                .($target ? "\n".$labelTarget.': '.round($target[$i] / $max * 100).'%' : '');
        @endphp
        <text x="{{ $x }}" y="{{ $yAwal }}" text-anchor="{{ $anchor }}" class="fill-muted text-[12px] font-medium hover:fill-ink" data-tip="{{ $tipLabel }}">
            @foreach ($baris as $j => $b)
                <tspan x="{{ $x }}" dy="{{ $j === 0 ? 0 : 13 }}">{{ $b }}</tspan>
            @endforeach
        </text>
    @endforeach
</svg>
