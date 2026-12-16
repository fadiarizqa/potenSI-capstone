@php
    $untukProdi ??= false;
    $warnaStatus = ['terverifikasi' => '#012dfe', 'menunggu' => '#aa7408', 'ditolak' => '#c62828'];
    $labelStatus = ['terverifikasi' => 'Terverifikasi', 'menunggu' => 'Menunggu', 'ditolak' => 'Ditolak'];
    $totalAjuan = array_sum($statusAjuan);
    $acuan = $profil ?? $pengajuanTerakhir;
    $kosong = 'flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed border-[#e1e3e6] p-6 text-center text-sm text-muted';
@endphp
    <div class="grid gap-6 md:grid-cols-2 min-[84rem]:grid-cols-[minmax(0,1.3fr)_minmax(200px,0.6fr)_minmax(0,1fr)]">
        <section class="relative h-[280px] overflow-hidden rounded-3xl bg-[linear-gradient(152.5deg,#0851bf_7.14%,#111111_78.57%)] p-7 text-white md:col-span-2 min-[84rem]:col-span-1">
            <img src="{{ asset('images/hero-glow.svg') }}" alt="" width="420" height="420" class="pointer-events-none absolute top-[-200px] left-[120px] max-w-none">

            <div class="relative flex h-full flex-col">
                <p class="text-sm text-white/80">{{ $untukProdi ? 'Kecocokan dengan job profile tujuan' : 'Kecocokan kamu dengan job profile' }}</p>
                <h2 class="mt-6 w-[200px] text-[36px] leading-[34px] font-medium tracking-[-0.03em]">{{ $acuan?->jobProfile->nama_job_profile ?? 'Belum dipilih' }}</h2>
                <span class="mt-auto w-fit rounded-full bg-white/10 px-3.5 py-2 text-xs font-medium">
                    Peminatan Terpilih: {{ $acuan?->kode_peminatan ?? '–' }}{{ $acuan && ! $profil ? ' · belum terverifikasi' : '' }}
                </span>
            </div>

            <div class="absolute top-[68px] right-[26px] grid size-36 place-items-center">
                <x-chart.ring :value="$kecocokan['persen'] ?? 0" track="rgba(255,255,255,0.12)" color="#ffffff" class="absolute inset-0" />
                <div class="relative text-center">
                    <p class="text-[36px] leading-none font-medium tracking-[-0.04em]" data-hitung>{{ isset($kecocokan['persen']) ? $kecocokan['persen'].'%' : '–' }}</p>
                    <p class="mt-1.5 text-xs text-white/60">{{ $kecocokan ? 'kecocokan' : 'belum dihitung' }}</p>
                </div>
            </div>
        </section>

        <section class="flex h-[280px] flex-col rounded-3xl bg-white px-[22px] py-6 shadow-soft">
            <p class="text-sm text-muted">Kompetensi terpenuhi</p>
            @if ($kecocokan)
                @php($k = $kecocokan['kompetensi'])
                <p class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-[68px] leading-none font-medium tracking-[-0.05em] text-ink">{{ $k['terpenuhi'] }}</span>
                    <span class="text-2xl text-muted">/{{ $k['total'] }}</span>
                </p>
                <div class="mt-auto grid w-fit grid-cols-7 gap-2.5" role="img" aria-label="{{ $k['terpenuhi'] }} dari {{ $k['total'] }} kompetensi terpenuhi">
                    @for ($i = 0; $i < $k['total']; $i++)
                        <span @class(['size-3.5 rounded-full', 'bg-brand' => $i < $k['terpenuhi'], 'bg-[#eef0f5]' => $i >= $k['terpenuhi']])></span>
                    @endfor
                </div>
                <p class="mt-5 text-sm text-muted">dari {{ $k['total'] }} kompetensi job profile tujuan (S ≥ 0,5)</p>
                <p class="mt-1 text-xs text-muted">Kuat {{ $k['status']['KUAT'] }} · Terpenuhi {{ $k['status']['TERPENUHI'] }} · Belum {{ $k['status']['BELUM'] }}</p>
            @else
                <p class="mt-2 text-[68px] leading-none font-medium tracking-[-0.05em] text-[#c9cdd6]">–</p>
                <p class="mt-auto text-sm text-muted">Dihitung setelah pengajuan diverifikasi</p>
            @endif
        </section>

        @if ($untukProdi)
        <section class="h-[280px] rounded-3xl bg-white p-6 shadow-soft">
            <h2 class="text-lg font-medium text-ink">Kesesuaian pilihan</h2>
            <div class="mt-4 space-y-3">
                <div class="rounded-xl bg-surface px-3.5 py-3">
                    <p class="text-xs text-muted">Job profile dituju</p>
                    <p class="mt-1 text-base font-semibold text-ink">{{ $acuan?->jobProfile->nama_job_profile ?? '–' }}
                        @isset($kecocokan['peringkatDituju']) <span class="ml-1 text-xs font-normal text-muted">peringkat #{{ $kecocokan['peringkatDituju'] }}</span> @endisset
                    </p>
                </div>
                <div class="rounded-xl bg-surface px-3.5 py-3">
                    <p class="text-xs text-muted">Hasil kecocokan teratas</p>
                    @if ($kecocokan)
                        <p class="mt-1 text-base font-semibold text-ink">{{ $kecocokan['teratas'] }}
                            <span class="ml-1 text-xs font-normal text-muted">{{ reset($kecocokan['peringkat']) }}%</span></p>
                    @else
                        <p class="mt-1 text-sm text-muted">Dihitung setelah pengajuan diverifikasi</p>
                    @endif
                </div>
                @if ($kecocokan && $acuan && $kecocokan['peringkatDituju'] === 1)
                    <span class="inline-flex rounded-full bg-[#e6f4ec] px-2.5 py-1 text-xs font-medium text-[#1e7f4f]">✓ Pilihan sesuai dengan hasil</span>
                @endif
            </div>
        </section>
        @else
        <section class="h-[280px] rounded-3xl bg-white p-6 shadow-soft">
            <h2 class="text-lg font-medium text-ink">Status data ajuan profil karier</h2>
            <div class="mt-9 flex items-center justify-center gap-5">
                <div class="relative grid size-36 shrink-0 place-items-center">
                    <x-chart.donut class="absolute inset-0" :segments="collect($statusAjuan)->map(fn ($v, $k) => ['value' => $v, 'color' => $warnaStatus[$k], 'tip' => $labelStatus[$k].chr(10).$v.' kegiatan · '.($totalAjuan ? round($v / $totalAjuan * 100) : 0).'%'])->values()->all()" />
                    <div class="relative text-center">
                        <p class="text-[32px] leading-none font-medium tracking-[-0.03em] text-ink" data-hitung>{{ $totalAjuan }}</p>
                        <p class="mt-1.5 text-xs text-muted">total kegiatan</p>
                    </div>
                </div>
                <dl class="grid grid-cols-[auto_auto] items-center gap-x-4 gap-y-4 text-sm text-ink">
                    @foreach ($statusAjuan as $status => $jumlah)
                        <dt class="flex items-center gap-2"><span class="size-2 rounded-full" style="background: {{ $warnaStatus[$status] }}"></span>{{ $labelStatus[$status] }}</dt>
                        <dd class="text-right font-medium">{{ $jumlah }}</dd>
                    @endforeach
                </dl>
            </div>
        </section>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        @foreach ([['Hard Skill', $hardSkill, 'hard'], ['Soft Skill (WEF)', $softSkill, 'soft']] as [$judul, $skill, $jenis])
            @php($namaJobRadar = $profil ? \Illuminate\Support\Str::after($pilihanJobRadar[$skill['idJob']] ?? '', ' · ') : null)
            <section class="flex min-h-[420px] flex-col gap-4 rounded-3xl bg-white p-5 shadow-soft">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <h2 class="shrink-0 text-lg font-medium text-ink">{{ $judul }}</h2>
                    @if ($profil)
                        <div class="flex min-w-0 flex-1 flex-wrap justify-end gap-2">
                            @if ($jumlahPengajuanTerverifikasi > 1)
                                <x-filter-select :name="\App\Support\DashboardMahasiswa::PARAM_RADAR_PENGAJUAN[$jenis]" :value="$skill['nomor']" :penuh="true"
                                    :options="$pilihanPengajuanRadar" :label="'Pengajuan sumber skor radar '.$judul" class="w-full max-w-[200px]" />
                            @endif
                            <x-filter-select :name="\App\Support\DashboardMahasiswa::PARAM_RADAR[$jenis]" :value="$skill['idJob']" :penuh="true"
                                :options="$pilihanJobRadar" :label="'Job role pembanding radar '.$judul" class="w-full max-w-[240px]"
                                title="{{ $pilihanJobRadar[$skill['idJob']] ?? '' }}" />
                        </div>
                    @endif
                </div>
                @if ($profil)
                    <p class="-mt-2 text-xs text-muted">
                        Skor dari Pengajuan #{{ $skill['nomor'] }}{{ $skill['terakhir'] ? ' (verifikasi terakhir)' : '' }}
                        · {{ $skill['jumlahTerbukti'] }} kompetensi {{ $namaJobRadar }} sudah punya skor
                        @if ($skill['terakhir'] && $skill['idJob'] === $profil->id_job_profile) · job profile tujuan @endif
                    </p>
                @endif

                @if ($profil && $skill['label'])
                    <div class="flex justify-center">
                        <x-chart.radar :labels="$skill['label']" :profil="$skill['profil']" :target="$skill['target']"
                            :label-profil="$untukProdi ? 'Skor mahasiswa' : 'Skor kamu'" />
                    </div>
                    <div class="flex items-center gap-4 text-xs text-muted">
                        <span class="flex items-center gap-1.5"><span class="h-1 w-3.5 rounded-sm bg-navy"></span>{{ $untukProdi ? 'Profil mahasiswa' : 'Profil kamu' }}</span>
                        <span class="flex items-center gap-1.5 text-[#9a9ca3]"><span class="h-1 w-3.5 rounded-sm bg-[#9a9ca3] opacity-50"></span>Kebutuhan {{ $namaJobRadar }} (bobot relatif)</span>
                    </div>
                @else
                    <div class="{{ $kosong }}">
                        {{ $profil ? "Job {$namaJobRadar} tidak punya kebutuhan kompetensi jenis ini." : ($untukProdi ? 'Radar skill muncul setelah pengajuan mahasiswa ini diverifikasi.' : 'Radar skill muncul setelah pengajuanmu diverifikasi Prodi.') }}
                    </div>
                @endif
            </section>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="flex min-h-[300px] flex-col rounded-3xl bg-white p-6 shadow-soft">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h2 class="text-lg font-medium text-ink">Kecocokan job role</h2>
                @if ($peringkatTerbaik)
                    <span class="text-xs text-muted">dari Pengajuan #{{ $profil->nomor_pengajuan }} · verifikasi terakhir</span>
                @endif
            </div>
            @if ($peringkatTerbaik)
                <ol class="mt-5 space-y-4">
                    @foreach ($peringkatTerbaik as $baris)
                        @php($teratas = $loop->first)
                        @php($persen = $baris['persen'])
                        <li class="flex items-start gap-3">
                            <span @class(['grid size-7 shrink-0 place-items-center rounded-full text-xs font-semibold', 'bg-brand text-white' => $teratas, 'bg-surface text-muted' => ! $teratas])>{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex justify-between gap-4 text-sm text-ink">
                                    <span class="flex min-w-0 items-baseline gap-2">
                                        <span @class(['truncate', 'font-medium' => $teratas])>{{ $baris['nama'] }}</span>
                                        @if ($baris['dipilih'])
                                            <span class="shrink-0 text-xs text-muted">job dituju</span>
                                        @else
                                            <span class="shrink-0 rounded-full bg-brand/10 px-2 py-0.5 text-[11px] font-medium text-brand"
                                                title="Bukan job pilihan{{ $untukProdi ? ' mahasiswa' : 'mu' }} di Pengajuan #{{ $baris['nomor'] }}, tapi kecocokannya tinggi.">Rekomendasi</span>
                                        @endif
                                    </span>
                                    <span class="font-medium">{{ $persen }}%</span>
                                </div>
                                <div class="mt-1.5 h-1.5 rounded-[3px] bg-surface">
                                    <div @class(['h-full rounded-[3px] bilah-tumbuh', 'bg-brand' => $teratas, 'bg-[#9a9ca3]' => ! $teratas]) style="width: {{ $persen }}%"></div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
                @php($linkRiwayat = $untukProdi ? route('prodi.data-mahasiswa.show', [$mahasiswa, 'tab' => 'riwayat']) : route('mahasiswa.status-verifikasi.index'))
                <a href="{{ $linkRiwayat }}" class="mt-auto pt-5 text-sm font-medium text-brand hover:underline">Lihat hasil kecocokan setiap pengajuan →</a>
            @else
                <div class="{{ $kosong }} mt-5">Peringkat kecocokan job role tampil setelah pengajuan diverifikasi Prodi.</div>
            @endif
        </section>

        <section class="flex min-h-[300px] flex-col rounded-3xl bg-white p-6 shadow-soft">
            <h2 class="text-lg font-medium text-ink">Gap prioritas{{ $acuan ? ' · '.$acuan->jobProfile->nama_job_profile : '' }}</h2>
            @if ($kecocokan)
                <p class="mt-1 text-xs text-muted">Skor tiap kompetensi job profile ini. Terpenuhi mulai {{ config('bobot_potensi.ambang_terpenuhi') * 100 }}%, kuat mulai {{ config('bobot_potensi.ambang_kuat') * 100 }}%.</p>

                <h3 class="mt-5 flex items-center gap-2 text-sm font-medium text-ink"><span class="size-2 rounded-full bg-[#c62828]"></span>Belum terpenuhi</h3>
                <p class="mt-1 text-xs text-muted">Hanya kompetensi yang sudah punya bukti dari mata kuliah atau kegiatan{{ $untukProdi ? ' mahasiswa' : 'mu' }}. Urut gap terbesar, maks. {{ config('bobot_potensi.gap_maks_per_jenis') }} per jenis.</p>
                @if ($kecocokan['gap'])
                    <ul class="mt-3 space-y-4">
                        @foreach ($kecocokan['gap'] as $baris)
                            <li class="grid grid-cols-[1fr_120px_auto] items-center gap-4 text-sm text-ink">
                                <span class="min-w-0">
                                    <span class="block truncate">{{ $baris['skill'] }}</span>
                                    <span class="text-xs text-muted">{{ $baris['jenis'] }}</span>
                                </span>
                                <span class="h-1.5 rounded-[3px] bg-surface" role="img" aria-label="Skor {{ $baris['persen'] }}%, target minimal 50%">
                                    <span class="block h-full rounded-[3px] bg-navy bilah-tumbuh" style="width: {{ $baris['persen'] }}%"></span>
                                </span>
                                <span class="justify-self-end rounded-full bg-[#fdecec] px-2.5 py-1 text-xs font-medium text-[#c62828]">{{ $baris['persen'] }}%</span>
                            </li>
                        @endforeach
                    </ul>
                @elseif ($kecocokan['kompetensi']['status']['BELUM'] === 0)
                    <p class="mt-3 rounded-xl bg-[#e6f4ec] px-4 py-3 text-sm text-[#1e7f4f]">Tidak ada gap. Semua kompetensi job profile ini sudah terpenuhi.</p>
                @else
                    <p class="mt-3 rounded-xl bg-surface px-4 py-3 text-sm text-muted">Kompetensi yang belum terpenuhi belum punya bukti dari mata kuliah atau kegiatan{{ $untukProdi ? ' mahasiswa' : 'mu' }}, jadi tidak ditampilkan di sini.</p>
                @endif

                <h3 class="mt-6 flex items-center gap-2 text-sm font-medium text-ink"><span class="size-2 rounded-full bg-[#1e7f4f]"></span>Sudah terpenuhi
                    <span class="text-xs font-normal text-muted">{{ count($kecocokan['terpenuhi']) }} kompetensi</span></h3>
                @if ($kecocokan['terpenuhi'])
                    @php($tampil = array_slice($kecocokan['terpenuhi'], 0, 4))
                    @php($sisa = array_slice($kecocokan['terpenuhi'], 4))
                    @foreach ([$tampil, $sisa] as $i => $daftar)
                        @continue(! $daftar)
                        @if ($i === 1) <details class="group mt-4"><summary class="cursor-pointer list-none text-sm font-medium text-brand hover:underline"><span class="group-open:hidden">Lihat {{ count($sisa) }} lainnya</span><span class="hidden group-open:inline">Sembunyikan</span></summary> @endif
                        <ul class="mt-3 space-y-4">
                            @foreach ($daftar as $baris)
                                <li class="grid grid-cols-[1fr_120px_auto] items-center gap-4 text-sm text-ink">
                                    <span class="min-w-0">
                                        <span class="block truncate">{{ $baris['skill'] }}</span>
                                        <span class="text-xs text-muted">{{ $baris['jenis'] }} · {{ $baris['kuat'] ? 'Kuat' : 'Terpenuhi' }}</span>
                                    </span>
                                    <span class="h-1.5 rounded-[3px] bg-surface" role="img" aria-label="Skor {{ $baris['persen'] }}%">
                                        <span class="block h-full rounded-[3px] bg-[#1e7f4f] bilah-tumbuh" style="width: {{ $baris['persen'] }}%"></span>
                                    </span>
                                    <span class="justify-self-end rounded-full bg-[#e6f4ec] px-2.5 py-1 text-xs font-medium text-[#1e7f4f]">{{ $baris['persen'] }}%</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($i === 1) </details> @endif
                    @endforeach
                @else
                    <p class="mt-3 text-sm text-muted">Belum ada kompetensi yang mencapai {{ config('bobot_potensi.ambang_terpenuhi') * 100 }}%.</p>
                @endif
            @else
                <div class="{{ $kosong }} mt-5">Gap kompetensi tampil setelah pengajuan diverifikasi Prodi.</div>
            @endif
        </section>
    </div>
