<x-layouts.app title="Approval Akademik">
    @php
        $tab = [
            ['label' => 'Menunggu Verifikasi', 'status' => \App\Enums\StatusPengajuan::Menunggu->value],
            ['label' => 'Terverifikasi', 'status' => \App\Enums\StatusPengajuan::Terverifikasi->value],
            ['label' => 'Ditolak', 'status' => \App\Enums\StatusPengajuan::Ditolak->value],
            ['label' => 'Semua', 'status' => 'semua'],
        ];
        $aktif = $statusAktif?->value ?? 'semua';
        $param = array_filter([
            'q' => $cari, 'angkatan' => $filter['angkatan'],
            'urutan' => $filter['urutan'] !== 'terbaru' ? $filter['urutan'] : null,
        ]);
        $adaFilter = $filter['angkatan'] || $filter['urutan'] !== 'terbaru';
    @endphp

    <div class="space-y-6">
        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Verifikasi data akademik</h2>
            <p class="mt-1 text-sm text-muted">Periksa indeks mata kuliah terhadap KHS mahasiswa (IPK dan jumlah SKS dihitung otomatis dari indeks). Mahasiswa baru bisa mengajukan tes kecocokan job profile (<a href="{{ route('prodi.approval.index') }}" class="text-brand hover:underline">Approval Kecocokan</a>) setelah data akademiknya disetujui.</p>
        </div>

        <section class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <nav aria-label="Filter status" class="tab-grup max-w-full overflow-x-auto">
                    @foreach ($tab as $t)
                        @php($jumlah = $t['status'] === 'semua' ? $totalSemua : ($jumlahPerStatus[$t['status']] ?? 0))
                        <a href="{{ route('prodi.verifikasi-akademik.index', ['status' => $t['status']] + $param) }}"
                            @if ($aktif === $t['status']) aria-current="page" @endif class="tab-status">
                            {{ $t['label'] }}
                            <span @class(['text-xs font-normal', 'opacity-75' => $aktif === $t['status'], 'text-brand/70' => $aktif !== $t['status']])>{{ $jumlah }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <form method="GET" action="{{ route('prodi.verifikasi-akademik.index') }}" role="search" class="flex-1 sm:w-[245px] sm:flex-none">
                        @foreach (['status' => $aktif] + $param as $nama => $nilai)
                            @if ($nama !== 'q') <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endif
                        @endforeach
                        <label for="cari" class="sr-only">Cari mahasiswa</label>
                        <input id="cari" name="q" type="search" value="{{ $cari }}" placeholder="Cari nama atau NIM…"
                            class="input-cari">
                    </form>

                    @include('prodi._filter-popover', [
                        'action' => route('prodi.verifikasi-akademik.index'),
                        'tetap' => ['status' => $aktif, 'q' => $cari],
                        'adaFilter' => $adaFilter,
                        'kelompok' => [
                            ['label' => 'Angkatan', 'name' => 'angkatan', 'semua' => 'Semua', 'dipilih' => $filter['angkatan'], 'pilihan' => array_combine($pilihanAngkatan, $pilihanAngkatan)],
                            ['label' => 'Urutkan', 'name' => 'urutan', 'dipilih' => $filter['urutan'], 'pilihan' => $pilihanUrutan],
                        ],
                    ])
                </div>
            </div>

            <ul class="space-y-3">
                @forelse ($mahasiswa as $m)
                    <li @class(['rounded-2xl border border-garis p-4', 'kartu-interaktif' => $statusAktif === \App\Enums\StatusPengajuan::Menunggu])>
                        <div class="flex items-start gap-3">
                            <x-avatar :url="$m->fotoUrl()" :inisial="$m->initials()" :nama="$m->nama_lengkap" class="size-9 text-xs" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-base font-medium text-ink">{{ $m->nama_lengkap }}</p>
                                        <p class="text-xs text-muted">{{ $m->nim }} · {{ $m->kelas ?? '–' }}</p>
                                    </div>
                                    <x-status-badge :status="$m->status_akademik" />
                                </div>
                                <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                                    <dl class="grid flex-1 grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-4">
                                        <div>
                                            <dt class="text-xs text-muted">IPK</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">{{ $m->ipk !== null ? number_format((float) $m->ipk, 2, ',', '.') : '–' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted">Isi data</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">{{ $m->jumlah_mk }} MK · {{ $m->jumlah_sks ?? 0 }} SKS</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted">KHS</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">{{ $m->khsRegistrasi ? 'Ada' : 'Belum ada' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs text-muted">Dikirim</dt>
                                            <dd class="mt-1 text-sm font-medium text-ink">{{ $m->tanggal_pengajuan_akademik?->locale('id')->translatedFormat('j M Y') ?? '–' }}</dd>
                                        </div>
                                    </dl>
                                    @if ($statusAktif === \App\Enums\StatusPengajuan::Menunggu)
                                        <a href="{{ route('prodi.verifikasi-akademik.show', $m) }}" class="btn-primary w-auto px-4 py-2.5">Periksa</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-garis p-10 text-center text-sm text-muted">
                        {{ $cari !== '' || $adaFilter ? 'Tidak ada mahasiswa yang sesuai dengan pencarian / filter ini.' : ($statusAktif === \App\Enums\StatusPengajuan::Menunggu ? 'Semua data akademik sudah diperiksa.' : 'Belum ada data.') }}
                    </li>
                @endforelse
            </ul>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-muted">Menampilkan {{ $mahasiswa->count() }} dari {{ $mahasiswa->total() }} mahasiswa</p>
                {{ $mahasiswa->onEachSide(1)->links('components.pagination') }}
            </div>
        </section>
    </div>
</x-layouts.app>
