<x-layouts.app title="Approval Kecocokan">
    @php
        $tab = [
            ['label' => 'Menunggu Verifikasi', 'status' => \App\Enums\StatusPengajuan::Menunggu, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Menunggu->value] ?? 0],
            ['label' => 'Terverifikasi', 'status' => \App\Enums\StatusPengajuan::Terverifikasi, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Terverifikasi->value] ?? 0],
            ['label' => 'Ditolak', 'status' => \App\Enums\StatusPengajuan::Ditolak, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Ditolak->value] ?? 0],
            ['label' => 'Semua', 'status' => null, 'jumlah' => $totalSemua],
        ];
        // Nilai query string tab aktif; tanpa parameter berarti Menunggu Verifikasi (default di controller).
        $statusParam = $filter['status']?->value ?? 'semua';
        $param = array_filter([
            'q' => $filter['cari'], 'angkatan' => $filter['angkatan'], 'peminatan' => $filter['peminatan'],
            'urutan' => $filter['urutan'] !== 'terbaru' ? $filter['urutan'] : null,
        ]);
        $adaFilter = $filter['angkatan'] || $filter['peminatan'] || $filter['urutan'] !== 'terbaru';
    @endphp

    <div class="space-y-6">
        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Approval kecocokan job profile</h2>
            <p class="mt-1 text-sm text-muted">Tinjau pengajuan profil karier (kegiatan dan skill) untuk tes kecocokan job profile, lalu verifikasi atau tolak dengan catatan. Data akademik diverifikasi terpisah di <a href="{{ route('prodi.verifikasi-akademik.index') }}" class="text-brand hover:underline">Approval Akademik</a>.</p>
        </div>

        <section class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <nav aria-label="Filter status" class="tab-grup flex-wrap">
                    @foreach ($tab as $t)
                        @php($aktif = $filter['status'] === $t['status'])
                        <a href="{{ route('prodi.approval.index', $param + ['status' => $t['status']?->value ?? 'semua']) }}"
                            @if ($aktif) aria-current="page" @endif class="tab-status">
                            {{ $t['label'] }}
                            <span @class(['text-xs font-normal', 'opacity-75' => $aktif, 'text-brand/70' => ! $aktif])>{{ $t['jumlah'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <form method="GET" action="{{ route('prodi.approval.index') }}" role="search" class="flex-1 sm:w-[245px] sm:flex-none">
                        @foreach (['status' => $statusParam] + $param as $nama => $nilai)
                            @if ($nama !== 'q') <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endif
                        @endforeach
                        <label for="cari" class="sr-only">Cari nama atau NIM</label>
                        <input id="cari" name="q" type="search" value="{{ $filter['cari'] }}" placeholder="Cari nama atau NIM…"
                            class="input-cari">
                    </form>

                    @include('prodi._filter-popover', [
                        'action' => route('prodi.approval.index'),
                        'tetap' => ['status' => $statusParam, 'q' => $filter['cari']],
                        'adaFilter' => $adaFilter,
                        'kelompok' => [
                            ['label' => 'Angkatan', 'name' => 'angkatan', 'semua' => 'Semua', 'dipilih' => $filter['angkatan'], 'pilihan' => array_combine($pilihanAngkatan, $pilihanAngkatan)],
                            ['label' => 'Peminatan', 'name' => 'peminatan', 'semua' => 'Semua', 'dipilih' => $filter['peminatan'], 'pilihan' => $pilihanPeminatan->pluck('kode_peminatan', 'kode_peminatan')->all()],
                            ['label' => 'Urutkan', 'name' => 'urutan', 'dipilih' => $filter['urutan'], 'pilihan' => $pilihanUrutan],
                        ],
                    ])
                </div>
            </div>

            <ul class="space-y-3">
                @forelse ($pengajuan as $p)
                    <li class="kartu-interaktif rounded-2xl border border-garis p-4">
                        <div class="flex items-start gap-3">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-surface text-xs font-medium text-muted">{{ $p->mahasiswa->initials() }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-base font-medium text-ink">{{ $p->mahasiswa->nama_lengkap }}</p>
                                        <p class="text-xs text-muted">{{ $p->mahasiswa->nim }}</p>
                                    </div>
                                    <x-status-badge :status="$p->status" />
                                </div>
                                <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                                    <dl class="grid flex-1 grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-5">
                                        <div>
                                            <dt class="text-xs text-muted">Peminatan</dt>
                                            <dd class="mt-1"><span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-2.5 py-1 text-xs font-medium text-ink"><span class="size-2 rounded-full" style="background: {{ config('potensi.warna_peminatan.'.$p->kode_peminatan, '#9a9ca3') }}"></span>{{ $p->kode_peminatan }}</span></dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted">Pengajuan</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">Pengajuan #{{ $p->nomor_pengajuan }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted">Isi data</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">{{ $p->jumlah_mk }} MK · {{ $p->kegiatan_count }} kegiatan</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted">Diajukan</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">{{ $p->tanggal_pengajuan->locale('id')->translatedFormat('j M Y') }}</dd>
                                        </div>
                                        <div class="min-w-0">
                                            @php($cocok = $p->kecocokanDipilih())
                                            <dt class="truncate text-xs text-muted" title="{{ $p->jobProfile->nama_job_profile }}">Kecocokan · {{ $p->jobProfile->nama_job_profile }}</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">
                                                @if ($cocok)
                                                    {{ (int) round($cocok->nilai_preferensi * 100) }}% <span class="text-xs font-normal text-muted">#{{ $cocok->peringkat }}</span>
                                                @else
                                                    <span class="font-normal text-muted">{{ $p->status === \App\Enums\StatusPengajuan::Ditolak ? 'Tidak dihitung' : 'Setelah verifikasi' }}</span>
                                                @endif
                                            </dd>
                                        </div>
                                    </dl>
                                    @if ($p->status === \App\Enums\StatusPengajuan::Menunggu)
                                        <a href="{{ route('prodi.approval.show', $p) }}" class="btn-primary w-auto px-4 py-2.5">Periksa</a>
                                    @else
                                        <a href="{{ route('prodi.approval.show', $p) }}" class="btn-netral w-auto px-4 py-2.5">Lihat detail</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-garis p-10 text-center text-sm text-muted">
                        {{ $totalSemua === 0 && ! $adaFilter && $filter['cari'] === '' ? 'Belum ada pengajuan dari mahasiswa.' : 'Tidak ada pengajuan yang sesuai dengan pencarian / filter ini.' }}
                    </li>
                @endforelse
            </ul>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-muted">Menampilkan {{ $pengajuan->count() }} dari {{ $pengajuan->total() }} pengajuan</p>
                {{ $pengajuan->onEachSide(1)->links('components.pagination') }}
            </div>
        </section>
    </div>
</x-layouts.app>
