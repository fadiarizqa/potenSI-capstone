{{--
    Ringkasan IPK/SKS + tabel nilai mata kuliah wajib (tab per peminatan) + kartu KHS. Hanya tampilan.
    Dipakai di Profil Karier langkah 2, detail pengajuan, dan Data Mahasiswa.
    Variabel: $peminatan (dengan mataKuliah), $nilai (keyBy kode_mk; NilaiMataKuliah / NilaiRegistrasi), $tabAktif (kode peminatan),
    $khs (Dokumen / DokumenRegistrasi, boleh null), $khsUrl, $ipk, $sks (opsional), $judulKhs (opsional), $keteranganKhs (opsional)
--}}
<div class="space-y-5">
    @if (isset($ipk) || isset($sks))
        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl bg-surface px-4 py-3">
                <dt class="text-xs text-muted">IPK</dt>
                <dd class="mt-1 text-base font-semibold text-ink">{{ $ipk !== null ? number_format((float) $ipk, 2, ',', '.') : '–' }}</dd>
            </div>
            <div class="rounded-xl bg-surface px-4 py-3">
                <dt class="text-xs text-muted">Jumlah SKS yang telah diambil</dt>
                <dd class="mt-1 text-base font-semibold text-ink">{{ $sks ?? '–' }}</dd>
            </div>
        </dl>
    @endif

    <h3 class="text-base font-medium text-ink">Nilai mata kuliah wajib</h3>

    <div role="tablist" aria-label="Peminatan" class="flex h-10 gap-1 rounded-xl border border-[#eee] p-1">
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
                        <th scope="col" class="w-1/2 p-2.5 font-medium">Mata Kuliah</th>
                        <th scope="col" class="p-2.5 font-medium">Nilai</th>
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
                                <p class="mt-0.5 text-xs {{ $diambil ? 'text-muted' : '' }}">({{ $mk->kode_mk }})</p>
                            </td>
                            @if ($diambil)
                                <td class="text-center font-medium text-ink">{{ $n->nilai_angka ?? '–' }}</td>
                                <td class="text-center font-medium text-ink">{{ $n->indeks ?? '–' }}</td>
                            @else
                                <td class="text-center text-muted">Belum diambil</td>
                                <td class="text-center text-muted">Belum diambil</td>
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
