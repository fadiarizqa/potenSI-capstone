{{--
    Revisi M4: pengajuan yang ditolak langsung bisa diperbaiki dari dashboard, Status Verifikasi, dan Profil Karier.
    $ditolak      : PengajuanProfil berstatus Ditolak (partial tidak tampil kalau null)
    $tautanDetail : tampilkan tombol "Lihat detail" (default true; false di halaman detail itu sendiri)
--}}
@php($tautanDetail ??= true)

@if ($ditolak)
    <div role="alert" class="flex flex-wrap items-start gap-3 rounded-2xl border border-[#f6c9c9] bg-[#fdecec] px-5 py-4 text-sm text-ink">
        <span class="mt-px grid size-6 shrink-0 place-items-center rounded-full bg-[#c62828] text-xs font-semibold text-white" aria-hidden="true">!</span>
        <div class="min-w-0 flex-1 basis-[320px]">
            <p class="font-semibold text-[#c62828]">Pengajuan #{{ $ditolak->nomor_pengajuan }} ditolak Prodi</p>
            @if ($ditolak->catatan_prodi)
                <p class="mt-1"><span class="font-medium">Catatan Prodi:</span> {{ $ditolak->catatan_prodi }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($tautanDetail)
                <a href="{{ route('mahasiswa.status-verifikasi.show', $ditolak->nomor_pengajuan) }}" class="btn-secondary w-auto px-4 py-2.5">Lihat detail</a>
            @endif
            <a href="{{ route('mahasiswa.status-verifikasi.resubmit', $ditolak->nomor_pengajuan) }}" class="btn-primary w-auto px-4 py-2.5">Perbaiki pengajuan</a>
        </div>
    </div>
@endif
