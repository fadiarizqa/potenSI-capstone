{{--
    Popover filter yang dipakai bersama Approval Akademik & Approval Kecocokan.
    $action    : URL halaman daftar
    $tetap     : parameter yang dibawa saat filter diterapkan/di-reset (status, q)
    $adaFilter : tampilkan titik penanda bila ada filter aktif
    $kelompok  : [['label' => ..., 'name' => ..., 'pilihan' => [nilai => teks], 'dipilih' => ..., 'semua' => 'Semua' | null], ...]
--}}
@php($chip = 'cursor-pointer rounded-full border border-garis px-3 py-1.5 text-sm text-ink transition hover:border-brand has-checked:border-brand has-checked:bg-brand/[0.07] has-checked:text-brand has-focus-visible:ring-2 has-focus-visible:ring-brand/30')
@php($tetap = array_filter($tetap, fn ($v) => $v !== null && $v !== ''))

<details class="relative" data-popover>
    <summary class="flex h-10 cursor-pointer list-none items-center gap-2 rounded-[10px] border border-brand bg-white px-4 text-sm font-medium text-brand hover:bg-[#eff1ff] [&::-webkit-details-marker]:hidden">
        <x-icon name="sort-brand" size="20" />
        Filter
        @if ($adaFilter) <span class="size-1.5 rounded-full bg-brand" aria-label="filter aktif"></span> @endif
    </summary>
    <form method="GET" action="{{ $action }}"
        class="absolute top-12 right-0 z-30 w-[256px] rounded-2xl border border-garis bg-white shadow-card">
        @foreach ($tetap as $nama => $nilai)
            <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
        @endforeach

        <div class="flex items-center justify-between px-4 pt-4 pb-1">
            <p class="text-sm font-semibold text-ink">Filter</p>
            <a href="{{ $action.($tetap ? '?'.http_build_query($tetap) : '') }}" class="text-xs font-medium text-brand hover:underline">Reset</a>
        </div>

        <div class="space-y-4 px-4 py-3">
            @foreach ($kelompok as $k)
                <fieldset>
                    <legend class="mb-2 text-xs text-muted">{{ $k['label'] }}</legend>
                    <div class="flex flex-wrap gap-1.5">
                        @if ($k['semua'] ?? null)
                            <label class="{{ $chip }}"><input type="radio" name="{{ $k['name'] }}" value="" class="sr-only" @checked(($k['dipilih'] ?? null) === null)>{{ $k['semua'] }}</label>
                        @endif
                        @foreach ($k['pilihan'] as $nilai => $teks)
                            <label class="{{ $chip }}"><input type="radio" name="{{ $k['name'] }}" value="{{ $nilai }}" class="sr-only" @checked((string) ($k['dipilih'] ?? '') === (string) $nilai)>{{ $teks }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="grid grid-cols-2 gap-3 border-t border-[#f0f0f0] p-4">
            <button type="button" data-tutup-popover class="btn-netral py-2.5">Batal</button>
            <button type="submit" class="rounded-xl bg-brand py-2.5 text-sm font-medium text-white hover:bg-brand-hover">Terapkan</button>
        </div>
    </form>
</details>
