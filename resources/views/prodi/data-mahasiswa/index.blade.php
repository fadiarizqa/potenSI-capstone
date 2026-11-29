{{-- Data Mahasiswa · daftar (Figma: "Data Mahasiswa") --}}
<x-layouts.app title="Data Mahasiswa">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Data mahasiswa</h2>
                <p class="mt-1 text-sm text-muted">Seluruh mahasiswa S1 Sistem Informasi dari setiap angkatan, beserta status data dan profil talentanya.</p>
            </div>
            <a href="{{ route('prodi.data-mahasiswa.unduh', request()->query()) }}" class="btn-secondary w-auto border-[#e1e3e6] px-4 py-3.5 text-ink hover:bg-surface">Unduh data (.xlsx)</a>
        </div>

        <section class="card space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted"><span class="text-base font-semibold text-ink">{{ number_format($mahasiswa->total(), 0, ',', '.') }}</span> mahasiswa</p>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" role="search" class="w-full sm:w-[240px]">
                        @foreach (request()->except('q', 'page') as $k => $v)
                            @if (is_scalar($v)) <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endif
                        @endforeach
                        <label for="cari" class="sr-only">Cari nama atau NIM</label>
                        <input id="cari" name="q" type="search" value="{{ $filter['cari'] }}" placeholder="Cari nama atau NIM…"
                            class="h-10 w-full rounded-[10px] border border-[#eee] bg-white px-3.5 text-sm text-ink placeholder:text-muted focus:border-brand focus:ring-2 focus:ring-brand/15 focus:outline-none">
                    </form>
                    <x-filter-select name="angkatan" :value="$filter['angkatan']" :options="$pilihanAngkatan" semua="Semua angkatan" label="Angkatan" />
                    <x-filter-select name="peminatan" :value="$filter['peminatan']" :options="$pilihanPeminatan" semua="Semua peminatan" label="Peminatan" />
                    <x-filter-select name="status" :value="$filter['status']" :options="$pilihanStatus" semua="Semua status" label="Status data" />
                    <x-filter-select name="job" :value="$filter['jobId']" :options="$pilihanJob" semua="Semua job role" label="Job role dituju" />
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-[#eee]">
                <table class="w-full min-w-[960px] text-sm">
                    <thead class="bg-surface text-muted">
                        <tr class="divide-x divide-[#f5f5f5]">
                            <th scope="col" class="p-2.5 pl-3 text-left font-medium">Mahasiswa</th>
                            <th scope="col" class="p-2.5 font-medium">Angkatan</th>
                            <th scope="col" class="p-2.5 font-medium">Kelas</th>
                            <th scope="col" class="p-2.5 font-medium">Peminatan</th>
                            <th scope="col" class="p-2.5 font-medium">Status data</th>
                            <th scope="col" class="p-2.5 text-left font-medium">Job role teratas</th>
                            <th scope="col" class="p-2.5 font-medium">Kecocokan</th>
                            <th scope="col" class="p-2.5 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f5f5f5] border-t border-[#f5f5f5]">
                        @forelse ($mahasiswa as $m)
                            @php($status = \App\Enums\StatusPengajuan::tryFrom((string) $m->pt_status))
                            @php($kode = $m->pt_kode_peminatan)
                            <tr class="h-16 divide-x divide-[#f5f5f5]">
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-[#eef0f5] text-xs font-medium text-navy">{{ $m->initials() }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-ink">{{ $m->nama_lengkap }}</p>
                                            <p class="text-xs text-muted">{{ $m->nim }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-ink">{{ $m->angkatan ?? '–' }}</td>
                                <td class="text-center text-ink">{{ $m->kelas ?? '–' }}</td>
                                <td class="text-center">
                                    @if ($kode)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-2.5 py-1 text-xs font-medium text-ink">
                                            <span class="size-1.5 rounded-full" style="background: {{ $warna[$kode] ?? '#9a9ca3' }}"></span>{{ $kode }}
                                        </span>
                                    @else
                                        <span class="text-muted">–</span>
                                    @endif
                                </td>
                                <td class="text-center"><x-status-badge :status="$status" /></td>
                                {{-- Peringkat 1 di profil talenta aktif (hasil_kecocokan) --}}
                                @if ($m->top_id_job_profile)
                                    <td class="px-3 text-sm text-ink">{{ $namaJob[$m->top_id_job_profile] ?? '–' }}</td>
                                    <td class="text-center font-medium text-ink">{{ (int) round($m->top_nilai * 100) }}%</td>
                                @else
                                    <td class="px-3 text-xs text-muted">Belum terbentuk</td>
                                    <td class="text-center text-muted">–</td>
                                @endif
                                <td class="text-center">
                                    <a href="{{ route('prodi.data-mahasiswa.show', $m) }}" aria-label="Lihat detail {{ $m->nama_lengkap }}" class="inline-flex rounded-full p-1 hover:bg-brand/5">
                                        <x-icon name="eye-blue" size="24" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-10 text-center text-muted">Tidak ada mahasiswa yang cocok dengan pencarian / filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-muted">Menampilkan {{ $mahasiswa->count() }} dari {{ number_format($mahasiswa->total(), 0, ',', '.') }} mahasiswa</p>
                {{ $mahasiswa->onEachSide(1)->links('components.pagination') }}
            </div>
        </section>
    </div>
</x-layouts.app>
