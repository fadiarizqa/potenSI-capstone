{{--
    Revisi M3: Profil Karier terkunci selama data akademik belum disetujui Prodi.
    Panel ini menggantikan form yang dinonaktifkan supaya alasannya jelas dan langsung ada langkah berikutnya.
--}}
@php
    $ditolak = $mahasiswa->status_akademik === \App\Enums\StatusPengajuan::Ditolak;
@endphp

<section aria-labelledby="judul-terkunci" class="card flex flex-col items-center px-6 py-10 text-center sm:px-10">
    <span @class([
        'grid size-16 place-items-center rounded-full',
        'bg-[#fdecec] text-[#c62828]' => $ditolak,
        'bg-[#fdf6e7] text-[#aa7408]' => ! $ditolak,
    ]) aria-hidden="true">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 10V8c0-3.31 1-6 6-6s6 2.69 6 6v2" />
            <path d="M17 22H7c-4 0-5-1-5-5v-2c0-4 1-5 5-5h10c4 0 5 1 5 5v2c0 4-1 5-5 5Z" />
            <path d="M12 18.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
        </svg>
    </span>

    <h2 id="judul-terkunci" class="mt-5 text-2xl font-medium tracking-[-0.04em] text-ink">Profil Karier belum bisa diisi</h2>
    <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted">
        @if ($ditolak)
            Data akademikmu <span class="font-medium text-[#c62828]">ditolak Prodi</span>. Perbaiki indeks atau KHS di halaman Profil Saya,
            lalu tunggu persetujuan Prodi. Setelah disetujui, halaman ini terbuka otomatis.
        @else
            Data akademikmu <span class="font-medium text-[#8a5d05]">sedang diverifikasi Prodi</span>. Profil Karier (tes kecocokan job profile)
            memakai nilai akademikmu, jadi baru bisa diisi setelah data akademik disetujui. Halaman ini terbuka otomatis.
        @endif
    </p>

    @if ($ditolak && $mahasiswa->catatan_akademik)
        <div class="mt-4 w-full max-w-xl rounded-xl border border-[#f6c9c9] bg-[#fdecec] px-4 py-3 text-left text-sm text-ink">
            <p class="font-semibold text-[#c62828]">Catatan Prodi</p>
            <p class="mt-1">{{ $mahasiswa->catatan_akademik }}</p>
        </div>
    @endif

    <div class="mt-8 flex flex-wrap justify-center gap-3">
        @if ($ditolak)
            <a href="{{ route('mahasiswa.profil.akademik') }}" class="btn-primary w-auto px-5 py-3">Perbaiki data akademik</a>
        @else
            <a href="{{ route('mahasiswa.profil') }}" class="btn-secondary w-auto px-5 py-3">Lihat data akademik di Profil</a>
        @endif
        <a href="{{ route('mahasiswa.dashboard') }}" class="btn-netral w-auto px-5 py-3">Kembali ke Dashboard</a>
    </div>
</section>
