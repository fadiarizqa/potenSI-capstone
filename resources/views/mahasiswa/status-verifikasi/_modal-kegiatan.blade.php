{{--
    Modal detail kegiatan (Figma: "Detail data pengajuan - … - Detail Kegiatan" → "Modal Detail Kegiatan").
    Sama untuk semua status; dibuka dari ikon mata di daftar Data non-akademik.
    Variabel: $k (Kegiatan), $nomor (urutan, mulai 1), $total, $namaSkill (id => nama), $idSebelum, $idBerikut (id modal tetangga / null),
    $buktiRoute (nama route file bukti; default milik mahasiswa)
--}}
@php
    $chipUtama = 'rounded-full bg-brand px-2.5 py-1 text-xs font-medium text-white';
    $chipPendukung = 'rounded-full bg-surface px-2.5 py-1 text-xs font-medium text-ink';
    $info = [
        'Kategori kegiatan' => $k->kategori->label(),
        'Penyelenggara' => $k->penyelenggara,
        'Tanggal mulai' => $k->tanggal_mulai->format('d-m-Y'),
        'Tanggal selesai' => $k->tanggal_selesai?->format('d-m-Y') ?? '–',
        'Durasi' => $k->durasi(),
    ];
    $skill = [
        'hard' => ['Hard skill', $k->hard_skill_utama_id, $k->hard_skill_pendukung ?? []],
        'soft' => ['Soft skill', $k->soft_skill_utama_id, $k->soft_skill_pendukung ?? []],
    ];
@endphp

<dialog id="modal-kegiatan-{{ $k->id }}" data-modal aria-labelledby="modal-kegiatan-{{ $k->id }}-judul"
    class="m-auto w-[640px] max-w-[calc(100%-2rem)] overflow-hidden rounded-[20px] bg-white p-0 text-ink shadow-[0_16px_40px_rgba(0,0,0,0.16)] backdrop:bg-[rgba(15,18,20,0.45)]">
    <div class="flex items-start gap-3 px-6 pt-6 pb-5">
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <span class="rounded-full bg-brand/10 px-2.5 py-1 text-xs font-medium text-brand">{{ $k->kategori->label() }}</span>
                <span class="text-xs text-muted">Kegiatan {{ $nomor }} dari {{ $total }}</span>
            </div>
            <h3 id="modal-kegiatan-{{ $k->id }}-judul" class="mt-1.5 text-xl font-semibold">{{ $k->nama }}</h3>
        </div>
        <button type="button" data-tutup-modal aria-label="Tutup" class="grid size-9 shrink-0 place-items-center rounded-[10px] bg-surface text-sm text-muted hover:bg-[#eef0f5]">✕</button>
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
            @foreach ($skill as [$label, $utama, $pendukung])
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-muted">{{ $label }} utama</p>
                        <div class="mt-2 flex"><span class="{{ $chipUtama }}">{{ $namaSkill[$utama] ?? '–' }}</span></div>
                    </div>
                    <div>
                        <p class="text-xs text-muted">{{ $label }} pendukung</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @forelse ($pendukung as $id)
                                <span class="{{ $chipPendukung }}">{{ $namaSkill[$id] ?? '–' }}</span>
                            @empty
                                <span class="text-xs text-muted">Tidak ada</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </section>

        <hr class="border-ink/[0.08]">

        <section class="space-y-2.5">
            <h4 class="text-sm font-semibold">Bukti kegiatan</h4>
            <div class="flex items-center gap-2 rounded-xl border border-[#eee] p-3">
                <x-icon name="file-pdf" size="46" />
                <div class="min-w-0 flex-1 text-xs">
                    <p class="truncate font-semibold text-[#1f1f1f]">{{ $k->bukti_nama_file }}</p>
                    <p class="mt-1 text-muted">Diunggah {{ $k->created_at->locale('id')->translatedFormat('j M Y') }} · {{ $k->ukuranBukti() }}</p>
                </div>
                <a href="{{ route($buktiRoute ?? 'mahasiswa.kegiatan.bukti', $k) }}" target="_blank" rel="noopener" aria-label="Buka file bukti {{ $k->nama }}" class="rounded-full p-1 hover:bg-brand/5">
                    <x-icon name="eye-blue" size="24" />
                </a>
            </div>
        </section>
    </div>

    <div class="flex items-center justify-between bg-surface px-6 py-4">
        <div class="flex gap-4 text-sm font-medium">
            <button type="button" @if ($idSebelum) data-modal-ke="{{ $idSebelum }}" @else disabled @endif
                class="text-brand hover:underline disabled:cursor-not-allowed disabled:text-[#9a9ca3] disabled:no-underline">‹&nbsp;&nbsp;Sebelumnya</button>
            <button type="button" @if ($idBerikut) data-modal-ke="{{ $idBerikut }}" @else disabled @endif
                class="text-brand hover:underline disabled:cursor-not-allowed disabled:text-[#9a9ca3] disabled:no-underline">Berikutnya&nbsp;&nbsp;›</button>
        </div>
        <button type="button" data-tutup-modal class="btn-primary w-auto p-4">Tutup</button>
    </div>
</dialog>
