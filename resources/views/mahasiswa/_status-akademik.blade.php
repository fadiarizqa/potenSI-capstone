{{--
    Pengingat status data akademik (catatan persiapan UAT no. 2 & 3). Dipakai di dashboard, Profil Karier, dan resubmit
    supaya mahasiswa tahu data akademik diperbarui lewat halaman Profil.
    $tautan (opsional, default true): tampilkan tombol ke halaman Profil.
--}}
@php
    $tautan ??= true;
    $status = $mahasiswa->status_akademik;
@endphp

@if ($status === \App\Enums\StatusPengajuan::Ditolak)
    <div role="alert" class="flex flex-wrap items-start gap-3 rounded-2xl border border-[#f6c9c9] bg-[#fdecec] px-5 py-4 text-sm text-ink">
        <span class="mt-px grid size-6 shrink-0 place-items-center rounded-full bg-[#c62828] text-xs font-semibold text-white" aria-hidden="true">!</span>
        <div class="min-w-0 flex-1">
            <p class="font-semibold text-[#c62828]">Data akademikmu ditolak Prodi</p>
            @if ($mahasiswa->catatan_akademik)
                <p class="mt-1">Catatan: {{ $mahasiswa->catatan_akademik }}</p>
            @endif
            <p class="mt-1 text-muted">Perbaiki indeks atau KHS, lalu tunggu persetujuan Prodi sebelum mengajukan profil karier.</p>
        </div>
        @if ($tautan)
            <a href="{{ route('mahasiswa.profil.akademik') }}" class="btn-primary w-auto px-4 py-2.5">Perbaiki data akademik</a>
        @endif
    </div>
@elseif ($status === \App\Enums\StatusPengajuan::Menunggu)
    <div role="status" class="flex flex-wrap items-start gap-3 rounded-2xl bg-[#fdf6e7] px-5 py-4 text-sm text-ink">
        <span class="mt-px grid size-6 shrink-0 place-items-center rounded-full bg-[#aa7408] text-xs font-semibold text-white" aria-hidden="true">i</span>
        <div class="min-w-0 flex-1">
            <p class="font-semibold text-[#8a5d05]">Data akademikmu sedang diverifikasi Prodi</p>
            <p class="mt-1 text-muted">
                Dikirim {{ $mahasiswa->tanggal_pengajuan_akademik?->locale('id')->translatedFormat('j M Y') ?? '–' }}.
                Profil karier (tes kecocokan job profile) bisa diajukan setelah data akademik disetujui.
            </p>
        </div>
        @if ($tautan)
            <a href="{{ route('mahasiswa.profil') }}" class="btn-secondary w-auto px-4 py-2.5">Lihat di Profil</a>
        @endif
    </div>
@elseif ($mahasiswa->perluPerbaruiAkademik())
    <div role="status" class="flex flex-wrap items-start gap-3 rounded-2xl bg-brand/[0.07] px-5 py-4 text-sm text-ink">
        <span class="mt-px grid size-6 shrink-0 place-items-center rounded-full bg-brand text-xs font-semibold text-white" aria-hidden="true">i</span>
        <div class="min-w-0 flex-1">
            <p class="font-semibold text-brand">Sudah semester baru, ada indeks baru?</p>
            <p class="mt-1 text-muted">Data akademikmu terakhir disetujui {{ $mahasiswa->tanggal_verifikasi_akademik->locale('id')->translatedFormat('j M Y') }}. Perbarui di Profil supaya hasil kecocokanmu memakai nilai terbaru.</p>
        </div>
        @if ($tautan)
            <a href="{{ route('mahasiswa.profil.akademik') }}" class="btn-secondary w-auto px-4 py-2.5">Perbarui indeks</a>
        @endif
    </div>
@endif
