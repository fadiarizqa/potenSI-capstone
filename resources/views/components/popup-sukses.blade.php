@props(['judul', 'pesan' => null, 'tombol' => 'Tutup', 'link' => null, 'tombolKedua' => null, 'linkKedua' => null])

<dialog data-popup aria-labelledby="popup-judul" @if ($pesan) aria-describedby="popup-pesan" @endif
    class="m-auto w-[420px] max-w-[calc(100%-2rem)] rounded-[20px] bg-white px-6 pt-8 pb-6 text-gray-900 shadow-xl backdrop:bg-[#0f121a]/35 backdrop:backdrop-blur-[2px]">
    <form method="dialog" class="relative flex flex-col items-center gap-4 text-center">
        {{-- Tombol X hanya bila tombol utama berupa link (mis. "Kembali ke daftar"); kalau tombol utama sudah menutup popup, X redundan. --}}
        @if ($link)
            <button type="submit" aria-label="Tutup" class="tombol-x absolute -top-4 -right-2">✕</button>
        @endif

        <x-icon name="successmark" size="96" />

        <div class="flex w-full flex-col gap-1.5">
            <h2 id="popup-judul" class="text-lg leading-[1.2] font-semibold text-[#101114]">{{ $judul }}</h2>
            @if ($pesan)
                <p id="popup-pesan" class="text-sm leading-[21px] text-[#5d6068]">{{ $pesan }}</p>
            @endif
        </div>

        <div @class(['mt-1 grid w-full gap-3', 'grid-cols-2' => $tombolKedua])>
            @if ($tombolKedua)
                <a href="{{ $linkKedua }}" class="inline-flex items-center justify-center rounded-xl border border-garis px-4 py-3.5 text-sm font-medium text-ink hover:bg-surface">{{ $tombolKedua }}</a>
            @endif
            @if ($link)
                <a href="{{ $link }}" autofocus class="btn-primary py-3.5">{{ $tombol }}</a>
            @else
                <button type="submit" autofocus @class(['py-3.5', 'btn-netral' => $tombol === 'Tutup', 'btn-primary' => $tombol !== 'Tutup'])>{{ $tombol }}</button>
            @endif
        </div>
    </form>
</dialog>
