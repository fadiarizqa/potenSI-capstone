@php
    $chip = 'rounded-full bg-surface px-2.5 py-1 text-xs font-medium text-ink';
    $info = [
        'Kategori kegiatan' => $k->kategori->nama_kategori,
        'Tingkat/capaian' => ($k->kriteriaSkor() ?? '–').' (skor '.$k->skor.')',
        'Penyelenggara' => $k->penyelenggara ?? '–',
        'Tanggal mulai' => $k->tanggal_mulai?->format('d-m-Y') ?? '–',
        'Tanggal selesai' => $k->tanggal_selesai?->format('d-m-Y') ?? '–',
        'Durasi' => $k->durasi(),
    ];
    $skill = ['Hard skill' => $k->getHardSkills(), 'Soft skill' => $k->getSoftSkills()];
    $bukti = $k->dokumen;
    $formPersetujuan ??= null;
    $sudahDiputuskan = ! $formPersetujuan && $k->status_verifikasi !== \App\Models\KegiatanNonAkademik::MENUNGGU;
@endphp

<dialog id="modal-kegiatan-{{ $k->id_kegiatan }}" data-modal aria-labelledby="modal-kegiatan-{{ $k->id_kegiatan }}-judul"
    class="m-auto w-[640px] max-w-[calc(100%-2rem)] overflow-hidden rounded-[20px] bg-white p-0 text-ink shadow-[0_16px_40px_rgba(0,0,0,0.16)] backdrop:bg-[#0f121a]/35 backdrop:backdrop-blur-[2px]">
    <div class="flex items-start gap-3 px-6 pt-6 pb-5">
        {{-- Nomor sama dengan bulatan di daftar kegiatan; kategori sudah ada di rincian di bawah. --}}
        <div class="flex min-w-0 flex-1 items-start gap-3">
            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand" aria-hidden="true">{{ $nomor }}</span>
            <h3 id="modal-kegiatan-{{ $k->id_kegiatan }}-judul" class="min-w-0 pt-0.5 text-xl font-semibold">
                <span class="sr-only">Kegiatan {{ $nomor }} dari {{ $total }}: </span>{{ $k->nama_kegiatan }}
            </h3>
        </div>
        <button type="button" data-tutup-modal aria-label="Tutup" class="tombol-x">✕</button>
    </div>

    <div class="max-h-[60vh] space-y-5 overflow-y-auto px-6 pt-5 pb-6">
        <dl class="grid gap-4 sm:grid-cols-2">
            @foreach ($info as $label => $isi)
                <div>
                    <dt class="text-xs text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $isi }}</dd>
                </div>
            @endforeach
        </dl>

        <hr class="border-ink/[0.08]">

        <section class="space-y-4">
            <h4 class="text-sm font-semibold">Skill yang diklaim</h4>
            @if ($formPersetujuan)
                <p class="text-xs text-muted">Hilangkan centang pada skill yang tidak didukung bukti. Hard skill hanya dihitung bila minimal satu hard skill disetujui.</p>
            @elseif ($sudahDiputuskan)
                <p class="text-xs text-muted">Skill yang dicoret tidak disetujui Prodi dan tidak dihitung.</p>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($skill as $label => $daftar)
                    <div>
                        <p class="text-xs text-muted">{{ $label }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @forelse ($daftar as $s)
                                @php($utama = $s->pivot?->peran === \App\Support\Perhitungan::UTAMA)
                                @if ($formPersetujuan)
                                    <label class="{{ $chip }} flex cursor-pointer items-center gap-1.5">
                                        <input type="checkbox" form="{{ $formPersetujuan }}" value="1" checked class="size-3.5 accent-brand"
                                            name="persetujuan[{{ $k->id_kegiatan }}][tag][{{ $s->kode_kompetensi }}]">
                                        {{ $s->nama_kompetensi }}@if ($utama) <span class="text-muted">(utama)</span>@endif
                                    </label>
                                @else
                                    <span @class([$chip, 'line-through opacity-60' => $sudahDiputuskan && ! $s->pivot?->disetujui])>
                                        {{ $s->nama_kompetensi }}@if ($utama) <span class="text-muted">(utama)</span>@endif
                                    </span>
                                @endif
                            @empty
                                <span class="text-xs text-muted">Tidak ada</span>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <hr class="border-ink/[0.08]">

        <section class="space-y-2.5">
            <h4 class="text-sm font-semibold">Bukti kegiatan</h4>
            @if ($bukti)
                <div class="flex items-center gap-2 rounded-xl border border-garis p-3">
                    <x-icon name="file-pdf" size="46" />
                    <div class="min-w-0 flex-1 text-xs">
                        <p class="truncate font-semibold text-[#1f1f1f]">{{ $bukti->nama_file }}</p>
                        <p class="mt-1 text-muted">Diunggah {{ $bukti->tanggal_unggah->locale('id')->translatedFormat('j M Y') }} · {{ $bukti->ukuranLabel() }}</p>
                    </div>
                    {{-- Revisi M6: pratinjau bukti langsung di halaman (mahasiswa & Prodi), tanpa pindah tab. --}}
                    <a href="{{ route($dokumenRoute, $bukti) }}" target="_blank" rel="noopener" aria-label="Pratinjau file bukti {{ $k->nama_kegiatan }}" title="Pratinjau"
                        data-pratinjau data-pratinjau-url="{{ route($dokumenRoute, $bukti) }}" data-pratinjau-nama="{{ $bukti->nama_file }}" class="rounded-full p-1 hover:bg-brand/5">
                        <x-icon name="eye-blue" size="24" />
                    </a>
                </div>
            @else
                <p class="text-xs text-muted">Tidak ada file bukti.</p>
            @endif
        </section>
    </div>

    <div class="flex items-center bg-surface px-6 py-4">
        <div class="flex gap-4 text-sm font-medium">
            <button type="button" @if ($idSebelum) data-modal-ke="{{ $idSebelum }}" @else disabled @endif
                class="text-brand hover:underline disabled:cursor-not-allowed disabled:text-[#9a9ca3] disabled:no-underline">‹&nbsp;&nbsp;Sebelumnya</button>
            <button type="button" @if ($idBerikut) data-modal-ke="{{ $idBerikut }}" @else disabled @endif
                class="text-brand hover:underline disabled:cursor-not-allowed disabled:text-[#9a9ca3] disabled:no-underline">Berikutnya&nbsp;&nbsp;›</button>
        </div>
    </div>
</dialog>
