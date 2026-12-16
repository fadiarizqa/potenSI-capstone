<x-layouts.app title="Approval Akademik">
    @php
        $tab = [
            ['label' => 'Menunggu Verifikasi', 'status' => \App\Enums\StatusPengajuan::Menunggu->value],
            ['label' => 'Disetujui', 'status' => \App\Enums\StatusPengajuan::Terverifikasi->value],
            ['label' => 'Ditolak', 'status' => \App\Enums\StatusPengajuan::Ditolak->value],
            ['label' => 'Semua', 'status' => 'semua'],
        ];
        $aktif = $statusAktif?->value ?? 'semua';
    @endphp

    <div class="space-y-6">
        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Verifikasi data akademik</h2>
            <p class="mt-1 text-sm text-muted">Periksa indeks mata kuliah terhadap KHS mahasiswa (IPK dan jumlah SKS dihitung otomatis dari indeks). Mahasiswa baru bisa mengajukan tes kecocokan job profile (<a href="{{ route('prodi.approval.index') }}" class="text-brand hover:underline">Approval Kecocokan</a>) setelah data akademiknya disetujui.</p>
        </div>

        <section class="card space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <nav aria-label="Filter status" class="flex max-w-full gap-1 overflow-x-auto rounded-xl bg-surface p-1">
                    @foreach ($tab as $t)
                        @php($jumlah = $t['status'] === 'semua' ? $totalSemua : ($jumlahPerStatus[$t['status']] ?? 0))
                        <a href="{{ route('prodi.verifikasi-akademik.index', array_filter(['status' => $t['status'], 'q' => $cari])) }}"
                            @if ($aktif === $t['status']) aria-current="page" @endif
                            @class([
                                'flex items-center gap-1.5 rounded-[9px] px-3.5 py-2 text-sm font-medium whitespace-nowrap transition',
                                'bg-brand text-white' => $aktif === $t['status'],
                                'text-ink hover:bg-white' => $aktif !== $t['status'],
                            ])>
                            {{ $t['label'] }}
                            <span @class(['text-xs font-normal', 'opacity-75' => $aktif === $t['status'], 'text-muted' => $aktif !== $t['status']])>{{ $jumlah }}</span>
                        </a>
                    @endforeach
                </nav>

                <form method="GET" action="{{ route('prodi.verifikasi-akademik.index') }}" role="search" class="w-full sm:w-[260px]">
                    <input type="hidden" name="status" value="{{ $aktif }}">
                    <label for="cari" class="sr-only">Cari mahasiswa</label>
                    <input id="cari" name="q" type="search" value="{{ $cari }}" placeholder="Cari nama atau NIM…"
                        class="h-10 w-full rounded-[10px] border border-[#eee] bg-white px-3.5 text-sm text-ink placeholder:text-muted focus:border-brand focus:ring-2 focus:ring-brand/15 focus:outline-none">
                </form>
            </div>

            <ul class="space-y-3">
                @forelse ($mahasiswa as $m)
                    <li class="kartu-interaktif rounded-2xl border border-[#eee] p-4">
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
                                    <a href="{{ route('prodi.verifikasi-akademik.show', $m) }}" class="btn-primary w-auto px-4 py-2.5">Periksa</a>
                                </div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-[#e1e3e6] p-10 text-center text-sm text-muted">
                        {{ $cari !== '' ? 'Tidak ada mahasiswa yang sesuai dengan pencarian ini.' : ($statusAktif === \App\Enums\StatusPengajuan::Menunggu ? 'Semua data akademik sudah diperiksa.' : 'Belum ada data.') }}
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
