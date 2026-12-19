<x-layouts.app title="Dashboard Prodi">
    @php
        $opsiAngkatan = collect($angkatanTersedia)->mapWithKeys(fn ($t) => [$t => "Angkatan $t"])->all();
        $angka = fn ($n) => number_format($n, 0, ',', '.');
        $persen = fn ($n) => number_format($n, 1, ',', '.').'%';
        $judul = 'text-lg font-medium text-ink';
        $sub = 'mt-1 text-sm text-muted';
    @endphp

    <div class="space-y-6">
        <x-sapaan :nama="auth()->user()->name" />

        {{-- Revisi UAT: banner aksi tinjau di bawah sapaan (frame Figma "Dashboard Prodi - revisi"). Tombol hanya muncul untuk jenis data yang menunggu; banner hilang kalau tidak ada. --}}
        @php
            $totalMenunggu = $menungguAkademik + $menungguPengajuan;
            $rincianMenunggu = collect([
                $menungguAkademik ? $angka($menungguAkademik).' data akademik' : null,
                $menungguPengajuan ? $angka($menungguPengajuan).' data pengajuan kecocokan' : null,
            ])->filter()->implode(' · ');
        @endphp
        @if ($totalMenunggu)
            <section aria-label="Perlu ditinjau" class="flex flex-wrap items-center gap-x-3.5 gap-y-3 rounded-2xl border border-[#f2ddb0] bg-[#fff8ec] px-5 py-3.5">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-[#d3a74f] text-base font-semibold text-white" aria-hidden="true">!</span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">{{ $angka($totalMenunggu) }} data menunggu verifikasi</p>
                    <p class="mt-0.5 text-xs text-muted">{{ $rincianMenunggu }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($menungguAkademik)
                        <a href="{{ route('prodi.verifikasi-akademik.index') }}" class="btn-primary w-auto px-4 py-2">Tinjau Data Akademik ({{ $angka($menungguAkademik) }})</a>
                    @endif
                    @if ($menungguPengajuan)
                        <a href="{{ route('prodi.approval.index', ['status' => \App\Enums\StatusPengajuan::Menunggu->value]) }}"
                            class="inline-flex items-center justify-center rounded-xl bg-[#121c38] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#0b1226] focus:ring-2 focus:ring-[#121c38]/30 focus:ring-offset-2 focus:outline-none active:scale-[0.98]">Tinjau Data Kecocokan ({{ $angka($menungguPengajuan) }})</a>
                    @endif
                </div>
            </section>
        @endif

        <div class="grid gap-6 md:grid-cols-2 min-[75rem]:grid-cols-[260px_1fr]">
            <section class="flex min-h-[176px] flex-col justify-between rounded-3xl bg-[linear-gradient(152.5deg,#0851bf_7.14%,#111111_78.57%)] p-6 text-white min-[75rem]:col-start-1 min-[75rem]:row-start-1">
                <p class="text-sm text-white/80">Mahasiswa aktif</p>
                <p class="text-[52px] leading-none font-medium tracking-[-0.05em]" data-hitung>{{ $angka($mahasiswaAktif) }}</p>
                <p class="text-sm text-white/80">semua angkatan ({{ min($angkatanTersedia) }}–{{ max($angkatanTersedia) }})</p>
            </section>

            <section class="flex min-h-[176px] flex-col justify-between rounded-3xl bg-white p-6 shadow-soft min-[75rem]:col-start-1 min-[75rem]:row-start-2">
                <p class="text-sm text-muted">Skor ≥ {{ config('bobot_potensi.ambang_kelayakan') * 100 }}% di minimal 1 job role</p>
                <p class="text-[52px] leading-none font-medium tracking-[-0.05em] text-ink" data-hitung>{{ $angka($layak['jumlah']) }}</p>
                <div>
                    <div class="h-1 rounded-full bg-[#eef0f5]"><div class="h-full rounded-full bg-brand bilah-tumbuh" style="width: {{ $layak['persen'] }}%"></div></div>
                    <p class="mt-3 text-sm text-muted">dari {{ $angka($layak['dari']) }} profil talenta aktif</p>
                </div>
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-soft md:col-span-2 min-[75rem]:col-span-1 min-[75rem]:col-start-2 min-[75rem]:row-span-2 min-[75rem]:row-start-1">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="{{ $judul }}">Status approval data mahasiswa</h2>
                        <p class="text-xs text-muted">{{ $angka($status['total']) }} mahasiswa aktif</p>
                    </div>
                    <x-filter-select name="status_angkatan" :value="$status['angkatan']" :options="$opsiAngkatan" semua="Semua angkatan" label="Angkatan untuk status pengisian" />
                </div>
                @foreach ([
                    ['judul' => 'Data akademik', 'baris' => $status['barisAkademik']],
                    ['judul' => 'Pengajuan kecocokan job profile', 'baris' => $status['baris']],
                ] as $grup)
                    <div @class(['mt-5', 'border-t border-[#eef0f5] pt-5' => ! $loop->first])>
                        <h3 class="text-sm font-medium text-ink">{{ $grup['judul'] }}</h3>
                        <div class="mt-3 flex h-2.5 gap-1 overflow-hidden rounded-full bg-[#eef0f5]" role="img"
                            aria-label="{{ $grup['judul'] }}: {{ collect($grup['baris'])->map(fn ($b) => "{$b['label']} {$b['jumlah']}")->implode(', ') }}">
                            @foreach ($grup['baris'] as $b)
                                @if ($b['jumlah'] > 0) <span class="h-full transition-[filter] first:rounded-l-full last:rounded-r-full hover:brightness-90 focus-visible:brightness-90 focus-visible:outline-none" tabindex="0"
                                    data-tip="{{ $grup['judul'] }} · {{ $b['label'] }}&#10;{{ $angka($b['jumlah']) }} mahasiswa · {{ $persen($b['persen']) }}" data-tip-warna="{{ $b['warna'] }}"
                                    style="width: {{ $b['persen'] }}%; background: {{ $b['warna'] }}"></span> @endif
                            @endforeach
                        </div>
                        <dl @class(['mt-4 grid grid-cols-2 gap-4', 'sm:grid-cols-4' => count($grup['baris']) === 4, 'sm:grid-cols-3' => count($grup['baris']) === 3])>
                            @foreach ($grup['baris'] as $b)
                                <div>
                                    <dt class="flex items-center gap-1.5 text-xs text-muted"><span class="size-2 rounded-full" style="background: {{ $b['warna'] }}"></span>{{ $b['label'] }}</dt>
                                    <dd class="mt-1 flex flex-wrap items-baseline gap-x-1.5">
                                        <span class="text-xl font-medium text-ink">{{ $angka($b['jumlah']) }}</span>
                                        <span class="text-xs text-muted">{{ $persen($b['persen']) }}</span>
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </section>
        </div>

        <div class="grid gap-6 xl:grid-cols-[414px_1fr]">
            <section class="rounded-3xl bg-white p-6 shadow-soft">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="{{ $judul }}">Sebaran peminatan</h2>
                        <p class="{{ $sub }}">Proporsi mahasiswa per peminatan</p>
                    </div>
                    <x-filter-select name="sebaran_angkatan" :value="$sebaran['angkatan']" :options="$opsiAngkatan" semua="Semua angkatan" label="Angkatan untuk sebaran peminatan" />
                </div>
                <div class="mt-10 flex flex-wrap items-center justify-center gap-6">
                    <div class="relative grid size-[172px] shrink-0 place-items-center">
                        <x-chart.donut class="absolute inset-0" :size="172" :stroke="34" :gap="2" cap="butt" track="#ffffff"
                            :segments="collect($sebaran['baris'])->map(fn ($b) => ['value' => $b['jumlah'], 'color' => $warna[$b['kode']], 'tip' => $b['kode'].chr(10).$angka($b['jumlah']).' mahasiswa · '.$persen($b['persen'])])->all()" />
                        <div class="relative text-center">
                            <p class="text-[28px] leading-none font-medium tracking-[-0.03em] text-ink">{{ $angka($sebaran['total']) }}</p>
                            <p class="mt-1 text-[10px] text-muted">mahasiswa</p>
                        </div>
                    </div>
                    <table class="text-sm text-ink">
                        <caption class="sr-only">Sebaran peminatan</caption>
                        @foreach ($sebaran['baris'] as $b)
                            <tr>
                                <th scope="row" class="py-1.5 pr-8 text-left font-medium"><span class="mr-2 inline-block size-2.5 rounded-sm align-middle" style="background: {{ $warna[$b['kode']] }}"></span>{{ $b['kode'] }}</th>
                                <td class="py-1.5 pr-5 text-right font-medium">{{ $b['jumlah'] }}</td>
                                <td class="py-1.5 text-right text-muted">{{ $persen($b['persen']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
                @if ($sebaran['total'] === 0)
                    <p class="mt-6 text-center text-xs text-muted">Belum ada mahasiswa yang mengisi Profil Karier.</p>
                @endif
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-soft">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="{{ $judul }}">Peminatan per kelas</h2>
                        <p class="{{ $sub }}">{{ count($perKelas['kelasTersedia']) }} kelas · angkatan {{ $perKelas['angkatan'] }}</p>
                    </div>
                    <div class="flex gap-2">
                        <x-filter-select name="kelas_angkatan" :value="$perKelas['angkatan']" :options="$opsiAngkatan" label="Angkatan untuk peminatan per kelas" />
                        <x-filter-select name="kelas" :value="$perKelas['kelas']" :options="array_combine($perKelas['kelasTersedia'], $perKelas['kelasTersedia'])" semua="Semua kelas" label="Kelas" />
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-4 text-xs text-muted">
                    @foreach ($warna as $kode => $w)
                        <span class="flex items-center gap-1.5"><span class="size-2 rounded-full" style="background: {{ $w }}"></span>{{ $kode }}</span>
                    @endforeach
                </div>

                @php
                    $skala = $perKelas['skalaMaks'];
                    $langkah = $skala <= 50 ? 10 : (int) ceil($skala / 5);
                    $garis = range(0, $skala, $langkah);
                @endphp
                <div class="mt-8 flex gap-3">
                    <div class="relative h-[190px] w-6 shrink-0 text-right text-xs text-muted" aria-hidden="true">
                        @foreach ($garis as $g)
                            <span class="absolute right-0 -translate-y-1/2 leading-none" style="bottom: calc({{ $g / $skala * 100 }}% - 0.5em)">{{ $g }}</span>
                        @endforeach
                    </div>
                    <div class="flex-1">
                        <div class="relative h-[190px]">
                            @foreach ($garis as $g)
                                <span class="absolute inset-x-0 border-t border-[#f0f0f0]" style="bottom: {{ $g / $skala * 100 }}%" aria-hidden="true"></span>
                            @endforeach
                            <div class="relative flex h-full items-end justify-around gap-2">
                                @foreach ($perKelas['kolom'] as $kolom)
                                    <div class="flex h-full w-full max-w-9 flex-col items-center justify-end" role="img" tabindex="0"
                                        data-tip="{{ $kolom['label'] }} · {{ $kolom['total'] }} mahasiswa{{ $kolom['total'] ? ': '.collect($kolom['per'])->filter()->map(fn ($n, $k) => "$k $n")->implode(', ') : '' }}"
                                        aria-label="Kelas {{ $kolom['label'] }}: {{ collect($kolom['per'])->map(fn ($n, $k) => "$k $n")->implode(', ') }}">
                                        <span class="mb-1 text-xs font-medium text-ink">{{ $kolom['total'] ?: '' }}</span>
                                        <div class="flex w-full flex-col-reverse overflow-hidden rounded-t-[3px]" style="height: {{ $kolom['total'] / $skala * 100 }}%">
                                            @foreach ($kolom['per'] as $kode => $n)
                                                @if ($n > 0) <span class="border-t border-white first:border-t-0" style="height: {{ $n / $kolom['total'] * 100 }}%; background: {{ $warna[$kode] }}"></span> @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="mt-2 flex justify-around gap-2 text-xs text-muted">
                            @foreach ($perKelas['kolom'] as $kolom)
                                <span class="w-full max-w-9 text-center leading-tight"><span class="block text-[10px]">{{ substr($kolom['label'], 0, strrpos($kolom['label'], '-')) }}</span>{{ $kolom['pendek'] }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <section class="rounded-3xl bg-white p-6 shadow-soft">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="{{ $judul }}">Kecenderungan job role</h2>
                    <p class="{{ $sub }}">
                        {{ $jobMode === 'cocok' ? 'Skor kecocokan tertinggi' : 'Job profile yang dituju di pengajuan terakhir' }} · {{ $angka($jobRole['total']) }} mahasiswa
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <nav aria-label="Jenis data" class="flex h-[38px] gap-0.5 rounded-[10px] bg-[#eff1ff] p-[3px]">
                        @foreach (['cocok' => 'Skor tertinggi', 'dituju' => 'Dituju mahasiswa'] as $mode => $label)
                            <a href="{{ request()->fullUrlWithQuery(['job_mode' => $mode]) }}" data-jaga-scroll @if ($jobMode === $mode) aria-current="page" @endif
                                @class(['flex items-center rounded-lg px-3 text-sm transition focus-visible:ring-2 focus-visible:ring-brand/30 focus-visible:outline-none', 'bg-brand font-medium text-white shadow-[0_1px_3px_0_rgba(0,0,0,0.06)]' => $jobMode === $mode, 'text-brand hover:bg-white' => $jobMode !== $mode])>{{ $label }}</a>
                        @endforeach
                    </nav>
                    <x-filter-select name="job_angkatan" :value="$jobRole['angkatan']" :options="$opsiAngkatan" semua="Semua angkatan" label="Angkatan untuk kecenderungan job role" />
                    <x-filter-select name="job_peminatan" :value="$jobRole['peminatanId']" :options="$peminatan->pluck('kode_peminatan', 'kode_peminatan')->all()" semua="Semua peminatan" label="Peminatan untuk kecenderungan job role" />
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-4 text-xs text-muted">
                @foreach ($warna as $kode => $w)
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full" style="background: {{ $w }}"></span>{{ $kode }}</span>
                @endforeach
            </div>

            @if ($jobRole['baris'] === [])
                <p class="mt-6 rounded-2xl border border-dashed border-garis p-10 text-center text-sm text-muted">
                    {{ $jobMode === 'cocok' ? 'Belum ada profil talenta terverifikasi untuk filter ini.' : 'Belum ada pengajuan untuk filter ini.' }}
                </p>
            @else
                @php($maksJob = max(array_column($jobRole['baris'], 'jumlah')))
                <ul class="mt-6 space-y-3">
                    @foreach ($jobRole['baris'] as $b)
                        <li class="grid grid-cols-[minmax(160px,220px)_1fr_auto] items-center gap-4 text-sm">
                            <span class="flex items-center gap-2 truncate text-ink">{{ $b['nama'] }} <span class="rounded bg-surface px-1.5 py-0.5 text-[10px] text-muted">{{ $b['kode'] }}</span></span>
                            <span class="h-5 overflow-hidden rounded bg-ink/[0.04]">
                                <span class="block h-full rounded bilah-tumbuh" style="width: {{ $b['jumlah'] / $maksJob * 100 }}%; background: {{ $warna[$b['kode']] }}"></span>
                            </span>
                            <span class="w-20 text-right"><span class="font-medium text-ink">{{ $b['jumlah'] }}</span> <span class="text-xs text-muted">{{ $persen($b['persen']) }}</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
