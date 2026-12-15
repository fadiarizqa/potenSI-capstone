@php
    $talenta = $pengajuan->profilTalenta;
    $tujuan = $pengajuan->kecocokanDipilih();
@endphp

@if ($talenta)
    <section class="rounded-3xl border border-[#eee] p-6 shadow-soft">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-medium text-ink">Hasil kecocokan · Pengajuan #{{ $pengajuan->nomor_pengajuan }}</h3>
            @isset($linkProfil)
                <a href="{{ $linkProfil }}" class="text-sm font-medium text-brand hover:underline">Lihat profil talenta lengkap →</a>
            @endisset
        </div>

        @if ($tujuan)
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-surface px-3.5 py-3">
                    <p class="text-xs text-muted">Job profile dituju</p>
                    <p class="mt-1 text-base font-semibold text-ink">{{ $pengajuan->jobProfile->nama_job_profile }}</p>
                </div>
                <div class="rounded-xl bg-surface px-3.5 py-3">
                    <p class="text-xs text-muted">Kecocokan · peringkat</p>
                    <p class="mt-1 text-base font-semibold text-ink">{{ (int) round($tujuan->nilai_preferensi * 100) }}%
                        <span class="ml-1 text-xs font-normal text-muted">peringkat #{{ $tujuan->peringkat }}</span>
                        @if ($tujuan->isEligible())
                            <span class="ml-1 rounded-full bg-[#e6f4ec] px-2 py-0.5 text-xs font-medium text-[#1e7f4f]">layak</span>
                        @endif
                    </p>
                </div>
                <div class="rounded-xl bg-surface px-3.5 py-3">
                    <p class="text-xs text-muted">Kompetensi terpenuhi</p>
                    <p class="mt-1 text-base font-semibold text-ink">{{ $tujuan->kompetensi_terpenuhi }} / {{ $tujuan->total_kompetensi }}</p>
                </div>
            </div>
        @endif

        @foreach ([$talenta->hasilKecocokan->take(5), $talenta->hasilKecocokan->slice(5)] as $i => $daftar)
            @continue($daftar->isEmpty())
            @if ($i === 1)
                <details class="group mt-3">
                    <summary class="cursor-pointer list-none text-sm font-medium text-brand hover:underline [&::-webkit-details-marker]:hidden">
                        <span class="group-open:hidden">Lihat semua {{ $talenta->hasilKecocokan->count() }} job role</span>
                        <span class="hidden group-open:inline">Sembunyikan</span>
                    </summary>
            @endif
            <ol @class(['space-y-3', 'mt-5' => $i === 0, 'mt-3' => $i === 1])>
                @foreach ($daftar as $h)
                    @php($persen = (int) round($h->nilai_preferensi * 100))
                    <li class="flex items-center gap-3 text-sm text-ink">
                        <span @class(['grid size-7 shrink-0 place-items-center rounded-full text-xs font-semibold',
                            'bg-brand text-white' => $h->id_job_profile === $pengajuan->id_job_profile,
                            'bg-surface text-muted' => $h->id_job_profile !== $pengajuan->id_job_profile])>{{ $h->peringkat }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ $h->jobProfile->nama_job_profile }}
                            <span class="ml-1 text-xs text-muted">{{ $h->jobProfile->kode_peminatan }}</span></span>
                        @if ($h->isEligible())
                            <span class="shrink-0 rounded-full bg-[#e6f4ec] px-2 py-0.5 text-xs font-medium text-[#1e7f4f]">layak</span>
                        @endif
                        <span class="w-24 shrink-0"><span class="block h-1.5 rounded-[3px] bg-surface"><span class="block h-full rounded-[3px] bg-brand bilah-tumbuh" style="width: {{ $persen }}%"></span></span></span>
                        <span class="w-10 shrink-0 text-right font-medium">{{ $persen }}%</span>
                    </li>
                @endforeach
            </ol>
            @if ($i === 1)
                </details>
            @endif
        @endforeach
    </section>
@endif
