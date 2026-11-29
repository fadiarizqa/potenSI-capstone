{{--
    Popup sukses (gaya dari desain Figma "Pop Up/AddMore" → Success, versi ringkas).
    Pakai: <x-popup-sukses judul="..." pesan="..." tombol="..." link="(opsional, tombol jadi link)" tombolKedua="…" linkKedua="…" />
    Otomatis terbuka saat halaman dimuat. Bisa ditutup lewat tombol, ikon ✕, tombol Esc, atau klik di luar kartu.
--}}
@props(['judul', 'pesan' => null, 'tombol' => 'Tutup', 'link' => null, 'tombolKedua' => null, 'linkKedua' => null])

<dialog data-popup aria-labelledby="popup-judul" @if ($pesan) aria-describedby="popup-pesan" @endif
    class="m-auto w-[420px] max-w-[calc(100%-2rem)] rounded-[20px] bg-white px-6 pt-8 pb-6 text-gray-900 shadow-xl backdrop:bg-[#0f121a]/45 backdrop:backdrop-blur-md">
    <form method="dialog" class="relative flex flex-col items-center gap-4 text-center">
        {{-- Tombol tutup melayang di pojok kanan atas, tidak memakan baris sendiri --}}
        <button type="submit" aria-label="Tutup" class="absolute -top-4 -right-2 rounded-full opacity-80 transition hover:opacity-100">
            <x-icon name="x-circle" size="24" />
        </button>

        <x-icon name="successmark" size="96" />

        <div class="flex w-full flex-col gap-1.5">
            <h2 id="popup-judul" class="text-lg leading-[1.2] font-semibold text-[#101114]">{{ $judul }}</h2>
            @if ($pesan)
                <p id="popup-pesan" class="text-sm leading-[21px] text-[#5d6068]">{{ $pesan }}</p>
            @endif
        </div>

        <div @class(['mt-1 grid w-full gap-3', 'grid-cols-2' => $tombolKedua])>
            @if ($tombolKedua)
                <a href="{{ $linkKedua }}" class="inline-flex items-center justify-center rounded-xl border border-[#eee] px-4 py-3.5 text-sm font-medium text-ink hover:bg-surface">{{ $tombolKedua }}</a>
            @endif
            @if ($link)
                <a href="{{ $link }}" autofocus class="btn-primary py-3.5">{{ $tombol }}</a>
            @else
                <button type="submit" autofocus class="btn-primary py-3.5">{{ $tombol }}</button>
            @endif
        </div>
    </form>
</dialog>
