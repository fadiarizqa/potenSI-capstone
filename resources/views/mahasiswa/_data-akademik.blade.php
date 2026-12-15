<div class="space-y-5">
    @if (isset($ipk) || isset($sks))
        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl bg-surface px-4 py-3">
                <dt class="text-xs text-muted">IPK <span class="text-[11px]">(dari indeks × SKS mata kuliah yang diisi)</span></dt>
                <dd class="mt-1 text-base font-semibold text-ink">{{ $ipk !== null ? number_format((float) $ipk, 2, ',', '.') : '–' }}</dd>
            </div>
            <div class="rounded-xl bg-surface px-4 py-3">
                <dt class="text-xs text-muted">Jumlah SKS (dari mata kuliah yang diisi)</dt>
                <dd class="mt-1 text-base font-semibold text-ink">{{ $sks ?? '–' }}</dd>
            </div>
        </dl>
    @endif

    <h3 class="text-base font-medium text-ink">Nilai mata kuliah wajib</h3>

    <div role="tablist" aria-label="Peminatan" class="flex h-10 max-w-full gap-1 overflow-x-auto rounded-xl border border-[#eee] p-1">
        @foreach ($peminatan as $p)
            <button type="button" role="tab" id="tab-{{ $p->kode_peminatan }}" aria-controls="panel-{{ $p->kode_peminatan }}"
                aria-selected="{{ $p->kode_peminatan === $tabAktif ? 'true' : 'false' }}" title="{{ $p->nama_peminatan }}"
                class="flex-1 rounded-[9px] text-sm font-medium text-ink aria-selected:bg-brand aria-selected:text-white">{{ $p->kode_peminatan }}</button>
        @endforeach
    </div>

    @foreach ($peminatan as $p)
        <div role="tabpanel" id="panel-{{ $p->kode_peminatan }}" aria-labelledby="tab-{{ $p->kode_peminatan }}"
            @class(['overflow-hidden rounded-2xl border border-[#eee]', 'hidden' => $p->kode_peminatan !== $tabAktif])>
            <table class="w-full text-sm">
                <caption class="sr-only">Nilai mata kuliah wajib {{ $p->nama_peminatan }}</caption>
                <thead class="bg-surface text-muted">
                    <tr class="divide-x divide-[#f5f5f5]">
                        <th scope="col" class="w-2/3 p-2.5 font-medium">Mata Kuliah</th>
                        <th scope="col" class="p-2.5 font-medium">Indeks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f5f5f5] border-t border-[#f5f5f5]">
                    @foreach ($p->mataKuliah as $mk)
                        @php($n = $nilai->get($mk->kode_mk))
                        @php($diambil = $n && $n->sudah_diambil)
                        <tr class="h-[57px] divide-x divide-[#f5f5f5]">
                            <td @class(['px-3 py-2.5', 'text-[#9a9ca3]' => ! $diambil])>
                                <p class="font-medium {{ $diambil ? 'text-ink' : '' }}">{{ $mk->nama_mk }}</p>
                                <p class="mt-0.5 text-xs {{ $diambil ? 'text-muted' : '' }}">({{ $mk->kode_mk }}) · {{ $mk->sks ?? '–' }} SKS</p>
                            </td>
                            @if ($diambil)
                                <td class="text-center font-medium text-ink">{{ $n->indeks ?? '–' }}</td>
                            @elseif ($n)
                                <td class="text-center text-muted">Belum diambil</td>
                            @else
                                {{-- Pengajuan lama hanya menyalin MK peminatan yang dipilih; MK lain tidak ikut dihitung. --}}
                                <td class="text-center text-xs text-muted" title="Pengajuan ini dibuat sebelum semua mata kuliah ikut dihitung">Tidak dihitung di pengajuan ini</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    @isset($judulKhs)
        <h3 class="pt-1 text-base font-medium text-ink">{{ $judulKhs }}</h3>
    @endisset

    @if ($khs)
        <div class="flex items-center gap-2 rounded-xl border border-[#eee] p-3">
            <x-icon name="file-pdf" size="46" />
            <div class="min-w-0 flex-1 text-xs">
                <p class="truncate font-semibold text-[#1f1f1f]">{{ $khs->nama_file }}</p>
                <p class="mt-1 text-muted">{{ $keteranganKhs ?? 'Diunggah '.$khs->tanggal_unggah?->locale('id')->translatedFormat('j M Y') }} · {{ $khs->ukuranLabel() }}</p>
            </div>
            <a href="{{ $khsUrl }}" target="_blank" rel="noopener" aria-label="Lihat KHS" class="rounded-full p-1 hover:bg-brand/5">
                <x-icon name="eye-blue" size="24" />
            </a>
        </div>
    @else
        <p class="rounded-xl border border-dashed border-[#e1e3e6] p-4 text-sm text-muted">Belum ada data KHS.</p>
    @endif
</div>
