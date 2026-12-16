<x-layouts.app title="Approval Kecocokan">
    @php
        $tab = [
            ['label' => 'Semua', 'status' => null, 'jumlah' => $totalSemua],
            ['label' => 'Menunggu Verifikasi', 'status' => \App\Enums\StatusPengajuan::Menunggu, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Menunggu->value] ?? 0],
            ['label' => 'Terverifikasi', 'status' => \App\Enums\StatusPengajuan::Terverifikasi, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Terverifikasi->value] ?? 0],
            ['label' => 'Ditolak', 'status' => \App\Enums\StatusPengajuan::Ditolak, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Ditolak->value] ?? 0],
        ];
        $param = array_filter([
            'q' => $filter['cari'], 'angkatan' => $filter['angkatan'], 'peminatan' => $filter['peminatan'],
            'urutan' => $filter['urutan'] !== 'terbaru' ? $filter['urutan'] : null,
        ]);
        $adaFilter = $filter['angkatan'] || $filter['peminatan'] || $filter['urutan'] !== 'terbaru';
        $chip = 'cursor-pointer rounded-full border border-[#e1e3e6] px-3 py-1.5 text-sm text-ink transition hover:border-brand has-checked:border-brand has-checked:bg-brand/[0.07] has-checked:text-brand';
    @endphp

    <div class="space-y-6">
        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Approval kecocokan job profile</h2>
            <p class="mt-1 text-sm text-muted">Tinjau pengajuan profil karier (kegiatan dan skill) untuk tes kecocokan job profile, lalu verifikasi atau tolak dengan catatan. Data akademik diverifikasi terpisah di <a href="{{ route('prodi.verifikasi-akademik.index') }}" class="text-brand hover:underline">Approval Akademik</a>.</p>
        </div>

        <section class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <nav aria-label="Filter status" class="flex flex-wrap gap-1 rounded-xl bg-surface p-1">
                    @foreach ($tab as $t)
                        @php($aktif = $filter['status'] === $t['status'])
                        <a href="{{ route('prodi.approval.index', $param + array_filter(['status' => $t['status']?->value])) }}"
                            @if ($aktif) aria-current="page" @endif
                            @class([
                                'flex items-center gap-1.5 rounded-[9px] px-3.5 py-2 text-sm font-medium whitespace-nowrap transition',
                                'bg-brand text-white' => $aktif,
                                'text-ink hover:bg-white' => ! $aktif,
                            ])>
                            {{ $t['label'] }}
                            <span @class(['text-xs font-normal', 'opacity-75' => $aktif, 'text-muted' => ! $aktif])>{{ $t['jumlah'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <form method="GET" action="{{ route('prodi.approval.index') }}" role="search" class="flex-1 sm:w-[245px] sm:flex-none">
                        @foreach (array_filter(['status' => $filter['status']?->value] + $param) as $nama => $nilai)
                            @if ($nama !== 'q') <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endif
                        @endforeach
                        <label for="cari" class="sr-only">Cari nama atau NIM</label>
                        <input id="cari" name="q" type="search" value="{{ $filter['cari'] }}" placeholder="Cari nama atau NIM…"
                            class="h-10 w-full rounded-[10px] border border-[#eee] bg-white px-3.5 text-sm text-ink placeholder:text-muted focus:border-brand focus:ring-2 focus:ring-brand/15 focus:outline-none">
                    </form>

                    <details class="relative" data-popover>
                        <summary class="flex h-10 cursor-pointer list-none items-center gap-2 rounded-[10px] bg-brand px-4 text-sm font-medium text-white hover:bg-brand-hover [&::-webkit-details-marker]:hidden">
                            <x-icon name="sort" size="20" />
                            Filter
                            @if ($adaFilter) <span class="size-1.5 rounded-full bg-white" aria-label="filter aktif"></span> @endif
                        </summary>
                        <form method="GET" action="{{ route('prodi.approval.index') }}"
                            class="absolute top-12 right-0 z-30 w-[256px] rounded-2xl border border-line bg-white shadow-card">
                            @if ($filter['status']) <input type="hidden" name="status" value="{{ $filter['status']->value }}"> @endif
                            @if ($filter['cari'] !== '') <input type="hidden" name="q" value="{{ $filter['cari'] }}"> @endif

                            <div class="flex items-center justify-between px-4 pt-4 pb-1">
                                <p class="text-sm font-semibold text-ink">Filter</p>
                                <a href="{{ route('prodi.approval.index', array_filter(['status' => $filter['status']?->value, 'q' => $filter['cari']])) }}" class="text-xs font-medium text-brand hover:underline">Reset</a>
                            </div>

                            <div class="space-y-4 px-4 py-3">
                                <fieldset>
                                    <legend class="mb-2 text-xs text-muted">Angkatan</legend>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($pilihanAngkatan as $tahun)
                                            <label class="{{ $chip }}"><input type="radio" name="angkatan" value="{{ $tahun }}" class="sr-only" @checked($filter['angkatan'] === $tahun)>{{ $tahun }}</label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <legend class="mb-2 text-xs text-muted">Peminatan</legend>
                                    <div class="flex flex-wrap gap-1.5">
                                        <label class="{{ $chip }}"><input type="radio" name="peminatan" value="" class="sr-only" @checked(! $filter['peminatan'])>Semua</label>
                                        @foreach ($pilihanPeminatan as $p)
                                            <label class="{{ $chip }}"><input type="radio" name="peminatan" value="{{ $p->kode_peminatan }}" class="sr-only" @checked($filter['peminatan'] === $p->kode_peminatan)>{{ $p->kode_peminatan }}</label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <legend class="mb-2 text-xs text-muted">Urutkan</legend>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($pilihanUrutan as $nilai => $label)
                                            <label class="{{ $chip }}"><input type="radio" name="urutan" value="{{ $nilai }}" class="sr-only" @checked($filter['urutan'] === $nilai)>{{ $label }}</label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            </div>

                            <div class="grid grid-cols-2 gap-3 border-t border-[#f0f0f0] p-4">
                                <button type="button" data-tutup-popover class="rounded-xl border border-[#e1e3e6] py-2.5 text-sm font-medium text-ink hover:bg-surface">Batal</button>
                                <button type="submit" class="rounded-xl bg-brand py-2.5 text-sm font-medium text-white hover:bg-brand-hover">Terapkan</button>
                            </div>
                        </form>
                    </details>
                </div>
            </div>

            <ul class="space-y-3">
                @forelse ($pengajuan as $p)
                    <li class="kartu-interaktif rounded-2xl border border-[#eee] p-4">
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
                                    <a href="{{ route('prodi.approval.show', $p) }}" class="btn-primary w-auto px-4 py-2.5">Lihat detail</a>
                                </div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-[#e1e3e6] p-10 text-center text-sm text-muted">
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
