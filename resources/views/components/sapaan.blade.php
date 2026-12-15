{{-- Catatan persiapan UAT no. 9: sapaan sesuai waktu (WIB) di atas dashboard. --}}
@props(['nama'])

@php
    $sekarang = now('Asia/Jakarta');
    $waktu = match (true) {
        $sekarang->hour < 11 => 'pagi',
        $sekarang->hour < 15 => 'siang',
        $sekarang->hour < 18 => 'sore',
        default => 'malam',
    };
    $namaDepan = \Illuminate\Support\Str::of($nama)->before(' ')->limit(20, '');
@endphp

<div {{ $attributes->class('flex flex-wrap items-end justify-between gap-3') }}>
    <div>
        <p class="text-sm text-muted">{{ $sekarang->locale('id')->translatedFormat('l, j F Y') }}</p>
        <h2 class="mt-1 text-[26px] leading-tight font-medium tracking-[-0.03em] text-ink">Selamat {{ $waktu }}, {{ $namaDepan }} <span class="inline-block origin-[70%_70%] motion-safe:animate-[lambai_1.6s_ease-in-out_0.6s_2]" aria-hidden="true">👋</span></h2>
    </div>
    {{ $slot }}
</div>
