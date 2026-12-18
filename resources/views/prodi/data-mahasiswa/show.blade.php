<x-layouts.app title="Data Mahasiswa">
    @php
        $chip = 'inline-flex gap-1 rounded-lg bg-surface px-2.5 py-[5px] text-xs';
        $tabs = ['ringkasan' => 'Ringkasan', 'akademik' => 'Data akademik', 'non-akademik' => 'Data non-akademik', 'riwayat' => 'Riwayat pengajuan'];
        $tgl = fn ($d) => $d?->locale('id')->translatedFormat('j M Y');
        $belumMengajukan = $terakhir === null;
    @endphp

    <div class="space-y-6">
        <a href="{{ $kembali['url'] }}" class="inline-block text-sm font-medium text-brand hover:underline">←&nbsp;&nbsp;{{ $kembali['label'] }}</a>

        <section class="flex flex-wrap items-center gap-5 rounded-3xl bg-white p-6 shadow-soft">
            <span @class([
                'grid size-16 shrink-0 place-items-center rounded-full text-xl font-semibold',
                'bg-navy text-white' => ! $belumMengajukan,
                'bg-ink/[0.12] text-muted' => $belumMengajukan,
            ])>{{ $mahasiswa->initials() }}</span>
            <div class="min-w-0 flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-2xl font-medium text-ink">{{ $mahasiswa->nama_lengkap }}</h2>
                    <x-status-badge :status="$terakhir?->status" />
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ([
                        'NIM' => $mahasiswa->nim,
                        'Kelas' => $mahasiswa->kelas ?? '—',
                        'Angkatan' => $mahasiswa->angkatan ?? '—',
                        'Peminatan' => $acuan?->kode_peminatan ?? '—',
                        'Job profile dituju' => $acuan?->jobProfile->nama_job_profile ?? '—',
                    ] as $label => $isi)
                        <span class="{{ $chip }}"><span class="text-muted">{{ $label }}</span><span class="font-medium text-ink">{{ $isi }}</span></span>
                    @endforeach
                </div>
            </div>
            <p class="text-xs text-muted">
                @if ($belumMengajukan)
                    {{ $mahasiswa->user?->created_at ? 'Terdaftar sejak '.$tgl($mahasiswa->user->created_at).' · ' : '' }}belum pernah mengajukan
                @elseif ($acuan)
                    Pengajuan #{{ $acuan->nomor_pengajuan }} · {{ $acuan->tanggal_verifikasi ? ($acuan->status === \App\Enums\StatusPengajuan::Ditolak ? 'ditolak ' : 'diverifikasi ').$tgl($acuan->tanggal_verifikasi) : 'diajukan '.$tgl($acuan->tanggal_pengajuan) }}
                @endif
            </p>
        </section>

        {{-- Catatan persiapan UAT lanjutan no. 5: data akademik yang belum disetujui tidak ditampilkan di sini. --}}
        @unless ($mahasiswa->akademikTerverifikasi())
            @php($ditolakAkademik = $mahasiswa->status_akademik === \App\Enums\StatusPengajuan::Ditolak)
            <div @class([
                'flex flex-wrap items-center gap-3 rounded-2xl border px-5 py-4 text-sm',
                'border-[#f2d9a6] bg-[#fdf6e7] text-[#7a5300]' => ! $ditolakAkademik,
                'border-[#f3c9c5] bg-[#fdecea] text-[#8e1f1f]' => $ditolakAkademik,
            ])>
                <p class="min-w-0 flex-1">
                    <span class="font-semibold">{{ $ditolakAkademik ? 'Data akademik terbaru ditolak.' : 'Data akademik terbaru menunggu verifikasi.' }}</span>
                    IPK, SKS, dan indeks terbaru belum ditampilkan sampai disetujui di Approval Akademik.
                    @unless ($belumMengajukan)
                        Profil talenta di bawah tetap memakai data akademik pengajuan yang sudah diverifikasi.
                    @endunless
                </p>
                <a href="{{ route('prodi.verifikasi-akademik.show', [$mahasiswa, ...\App\Support\AsalHalaman::DARI_PROFIL]) }}" class="shrink-0 rounded-full border border-current px-3.5 py-1.5 text-xs font-medium hover:bg-white/60">Buka Approval Akademik</a>
            </div>
        @endunless

        @if ($menungguVerifikasi)
            <dialog id="modal-perlu-verifikasi" data-modal data-buka-otomatis aria-labelledby="modal-perlu-verifikasi-judul"
                class="m-auto w-[480px] max-w-[calc(100%-2rem)] rounded-[20px] bg-white p-6 shadow-[0_20px_24px_-4px_rgba(16,24,40,0.08)] backdrop:bg-[#0f121a]/35 backdrop:backdrop-blur-[2px]">
                <h3 id="modal-perlu-verifikasi-judul" class="text-xl font-semibold text-[#1f1f1f]">Ada pengajuan yang perlu diverifikasi</h3>
                <p class="mt-2 text-sm text-muted">Pengajuan #{{ $menungguVerifikasi->nomor_pengajuan }} milik {{ $mahasiswa->nama_lengkap }} masih menunggu verifikasi Prodi.</p>
                <div class="mt-8 flex justify-end gap-4">
                    <button type="button" data-tutup-modal class="h-[34px] rounded-lg border border-brand px-6 text-sm font-medium text-brand hover:bg-brand/5">Nanti saja</button>
                    <a href="{{ route('prodi.approval.show', [$menungguVerifikasi, ...\App\Support\AsalHalaman::DARI_PROFIL]) }}" class="inline-flex h-[34px] items-center rounded-lg bg-brand px-6 text-sm font-medium text-white hover:bg-brand-hover">Tinjau pengajuan</a>
                </div>
            </dialog>
        @endif

        @if ($belumMengajukan)
            <section class="flex flex-col items-center gap-5 rounded-3xl bg-white px-6 pt-12 pb-10 text-center shadow-soft sm:px-12">
                <span class="grid size-[72px] place-items-center rounded-full bg-surface"><x-icon name="user-search" size="32" /></span>
                <div class="space-y-2">
                    <h3 class="text-xl font-semibold text-ink">Profil talenta belum tersedia</h3>
                    <p class="mx-auto max-w-[520px] text-sm text-muted">
                        {{ \Illuminate\Support\Str::before($mahasiswa->nama_lengkap, ' ') }} belum mengisi dan mengajukan data profil karier, jadi Prodi belum bisa memantau kecocokan job role, kompetensi, maupun data akademik dan non-akademiknya.
                    </p>
                </div>
            </section>
        @else
            <nav aria-label="Bagian data mahasiswa" class="flex gap-7 overflow-x-auto border-b border-garis">
                @foreach ($tabs as $kunci => $label)
                    <a href="{{ route('prodi.data-mahasiswa.show', [$mahasiswa, 'tab' => $kunci, ...$kembali['query']]) }}" data-jaga-scroll @if ($tab === $kunci) aria-current="page" @endif
                        @class([
                            '-mb-px border-b-2 pb-3 text-base whitespace-nowrap transition',
                            'border-brand font-medium text-brand' => $tab === $kunci,
                            'border-transparent text-muted hover:text-ink' => $tab !== $kunci,
                        ])>{{ $label }}</a>
                @endforeach
            </nav>

            @if ($tab === 'ringkasan')
                @include('mahasiswa._ringkasan-talenta', ['untukProdi' => true])
            @elseif ($tab === 'akademik')
                @php($khs = $acuan->dokumen->firstWhere('jenis_dokumen', \App\Enums\JenisDokumen::Khs))
                <section class="card">
                    <h3 class="mb-4 text-base font-medium text-ink">Data akademik</h3>
                    @include('mahasiswa._data-akademik', [
                        'tabAktif' => $acuan->kode_peminatan, 'nilai' => $acuan->nilaiMataKuliah->keyBy('kode_mk'),
                        'khs' => $khs, 'khsUrl' => $khs ? route('prodi.dokumen', $khs) : null,
                        // IPK & SKS tersimpan selalu data terbaru; tampilkan hanya kalau sudah disetujui Prodi.
                        'ipk' => $mahasiswa->akademikTerverifikasi() ? $mahasiswa->ipk : null,
                        'sks' => $mahasiswa->akademikTerverifikasi() ? $mahasiswa->jumlah_sks : null,
                    ])
                </section>
            @elseif ($tab === 'non-akademik')
                <section class="card">
                    <h3 class="mb-4 text-base font-medium text-ink">Data non-akademik</h3>
                    @include('pengajuan._daftar-kegiatan', ['daftarKegiatan' => $acuan->kegiatan, 'dokumenRoute' => 'prodi.dokumen', 'bagian' => 'daftar'])
                </section>
                @include('pengajuan._daftar-kegiatan', ['daftarKegiatan' => $acuan->kegiatan, 'dokumenRoute' => 'prodi.dokumen', 'bagian' => 'modal'])
            @elseif ($tab === 'riwayat')
                @include('pengajuan._riwayat', ['riwayat' => $riwayatPengajuan, 'linkDetail' => fn ($p) => route('prodi.approval.show', [$p, ...\App\Support\AsalHalaman::DARI_PROFIL])])
            @endif
        @endif
    </div>
</x-layouts.app>
