{{-- Data Mahasiswa · detail (Figma: "Data Mahasiswa - Detail - Ringkasan / Data akademik / Data non-akademik / Belum Mengajukan") --}}
<x-layouts.app title="Data Mahasiswa">
    @php
        $chip = 'inline-flex gap-1 rounded-lg bg-surface px-2.5 py-[5px] text-xs';
        $tabs = ['ringkasan' => 'Ringkasan', 'akademik' => 'Data akademik', 'non-akademik' => 'Data non-akademik'];
        $tgl = fn ($d) => $d?->locale('id')->translatedFormat('j M Y');
        $belumMengajukan = $terakhir === null;
    @endphp

    <div class="space-y-6">
        <a href="{{ route('prodi.data-mahasiswa.index') }}" class="inline-block text-sm font-medium text-brand hover:underline">←&nbsp;&nbsp;Kembali ke data mahasiswa</a>

        {{-- Identitas --}}
        <section class="flex flex-wrap items-center gap-5 rounded-3xl bg-white p-6 shadow-soft">
            <span @class([
                'grid size-16 shrink-0 place-items-center rounded-full text-xl font-semibold',
                'bg-navy text-white' => ! $belumMengajukan,
                'bg-ink/[0.12] text-muted' => $belumMengajukan,
            ])>{{ $user->initials() }}</span>
            <div class="min-w-0 flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-2xl font-medium text-ink">{{ $user->name }}</h2>
                    <x-status-badge :status="$terakhir?->status" />
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ([
                        'NIM' => $user->nim,
                        'Kelas' => $user->kelas ?? '—',
                        'Angkatan' => $user->angkatan ?? '—',
                        'Peminatan' => $acuan?->peminatan->kode ?? '—',
                        'Job profile dituju' => $acuan?->jobProfile->nama ?? '—',
                    ] as $label => $isi)
                        <span class="{{ $chip }}"><span class="text-muted">{{ $label }}</span><span class="font-medium text-ink">{{ $isi }}</span></span>
                    @endforeach
                </div>
            </div>
            <p class="text-xs text-muted">
                @if ($belumMengajukan)
                    Terdaftar sejak {{ $tgl($user->created_at) }} · belum pernah mengajukan
                @elseif ($acuan)
                    Pengajuan #{{ $acuan->nomor }} · {{ $acuan->diverifikasi_at ? ($acuan->status === \App\Enums\StatusPengajuan::Ditolak ? 'ditolak ' : 'diverifikasi ').$tgl($acuan->diverifikasi_at) : 'diajukan '.$tgl($acuan->created_at) }}
                @endif
            </p>
        </section>

        @if ($belumMengajukan)
            {{-- Belum pernah mengajukan --}}
            <section class="flex flex-col items-center gap-5 rounded-3xl bg-white px-6 pt-12 pb-10 text-center shadow-soft sm:px-12">
                <span class="grid size-[72px] place-items-center rounded-full bg-surface"><x-icon name="user-search" size="32" /></span>
                <div class="space-y-2">
                    <h3 class="text-xl font-semibold text-ink">Profil talenta belum tersedia</h3>
                    <p class="mx-auto max-w-[520px] text-sm text-muted">
                        {{ \Illuminate\Support\Str::before($user->name, ' ') }} belum mengisi dan mengajukan data profil karier, jadi Prodi belum bisa memantau kecocokan job role, kompetensi, maupun data akademik dan non-akademiknya.
                    </p>
                </div>
            </section>
        @else
            {{-- Tab --}}
            <nav aria-label="Bagian data mahasiswa" class="flex gap-7 overflow-x-auto border-b border-[#e7e8ec]">
                @foreach ($tabs as $kunci => $label)
                    <a href="{{ route('prodi.data-mahasiswa.show', [$user, 'tab' => $kunci]) }}" @if ($tab === $kunci) aria-current="page" @endif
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
                <section class="card">
                    <h3 class="mb-4 text-base font-medium text-ink">Data akademik</h3>
                    @include('mahasiswa._data-akademik', ['tabAktif' => $acuan->peminatan->kode, 'dataAkademik' => $user->dataAkademik, 'khsUrl' => route('prodi.khs', $user)])
                </section>
            @elseif ($tab === 'non-akademik')
                <section class="card">
                    <h3 class="mb-4 text-base font-medium text-ink">Data non-akademik</h3>
                    <ul class="space-y-3">
                        @forelse ($acuan->kegiatan as $k)
                            <li class="flex items-center gap-3 rounded-xl border border-[#eee] px-4 py-3.5">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand">{{ $loop->iteration }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-ink">{{ $k->nama }}</p>
                                    <p class="truncate text-xs text-muted">{{ $k->kategori->label() }} · {{ $k->penyelenggara }} · {{ $k->periode() }}</p>
                                </div>
                                <button type="button" data-buka-modal="modal-kegiatan-{{ $k->id }}" aria-label="Lihat detail {{ $k->nama }}" class="rounded-full p-1 hover:bg-brand/5">
                                    <x-icon name="eye-blue" size="24" />
                                </button>
                            </li>
                        @empty
                            <li class="rounded-xl border border-dashed border-[#e1e3e6] p-4 text-sm text-muted">Tidak ada kegiatan non-akademik di pengajuan ini.</li>
                        @endforelse
                    </ul>
                </section>
                @php($daftarKegiatan = $acuan->kegiatan->values())
                @foreach ($daftarKegiatan as $i => $k)
                    @include('mahasiswa.status-verifikasi._modal-kegiatan', [
                        'k' => $k, 'nomor' => $i + 1, 'total' => $daftarKegiatan->count(), 'namaSkill' => $namaSkill, 'buktiRoute' => 'prodi.kegiatan.bukti',
                        'idSebelum' => $i > 0 ? 'modal-kegiatan-'.$daftarKegiatan[$i - 1]->id : null,
                        'idBerikut' => $i < $daftarKegiatan->count() - 1 ? 'modal-kegiatan-'.$daftarKegiatan[$i + 1]->id : null,
                    ])
                @endforeach
            @endif
        @endif
    </div>
</x-layouts.app>
