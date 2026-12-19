{{-- Penanda langkah registrasi: garis progres + badge "Langkah x/3". --}}
@php($total = 3)
<div class="space-y-4">
    <div class="grid grid-cols-3 gap-2" aria-hidden="true">
        @for ($i = 1; $i <= $total; $i++)
            <span @class(['h-1 rounded-[2px]', 'bg-brand' => $i <= $langkah, 'bg-garis' => $i > $langkah])></span>
        @endfor
    </div>
    <div class="flex justify-end">
        <span class="rounded-full bg-[#eff1ff] px-2 py-1 text-base text-brand">Langkah {{ $langkah }}/{{ $total }}</span>
    </div>
</div>
