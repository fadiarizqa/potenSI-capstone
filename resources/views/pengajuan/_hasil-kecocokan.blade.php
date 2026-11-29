{{--
    Hasil kecocokan yang tercatat untuk SATU pengajuan (dihitung saat verifikasi).
    Dipakai di detail approval (Prodi) dan detail Status Verifikasi (mahasiswa).
    Variabel: $pengajuan (dengan profilTalenta.hasilKecocokan.jobProfile, profilTalenta.parameter, jobProfile),
              $linkProfil (opsional, tautan "Lihat profil talenta lengkap").
--}}
@php
    $talenta = $pengajuan->profilTalenta;
    $tujuan = $pengajuan->kecocokanDipilih();
    $ambang = $talenta?->parameter->ambang_kelayakan;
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
                        @if ($tujuan->nilai_preferensi >= $ambang)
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

        <ol class="mt-5 space-y-3">
            @foreach ($talenta->hasilKecocokan->take(5) as $h)
                @php($persen = (int) round($h->nilai_preferensi * 100))
                <li class="flex items-center gap-3 text-sm text-ink">
                    <span @class(['grid size-7 shrink-0 place-items-center rounded-full text-xs font-semibold',
                        'bg-brand text-white' => $h->id_job_profile === $pengajuan->id_job_profile,
                        'bg-surface text-muted' => $h->id_job_profile !== $pengajuan->id_job_profile])>{{ $h->peringkat }}</span>
                    <span class="min-w-0 flex-1 truncate">{{ $h->jobProfile->nama_job_profile }}</span>
                    <span class="w-24 shrink-0"><span class="block h-1.5 rounded-[3px] bg-surface"><span class="block h-full rounded-[3px] bg-brand" style="width: {{ $persen }}%"></span></span></span>
                    <span class="w-10 shrink-0 text-right font-medium">{{ $persen }}%</span>
                </li>
            @endforeach
        </ol>
    </section>
@endif
