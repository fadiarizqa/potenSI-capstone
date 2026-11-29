{{--
    Tabel nilai mata kuliah wajib (tab per peminatan) + kartu KHS. Hanya tampilan.
    Dipakai di Profil Karier langkah 2 dan detail Status Verifikasi.
    Variabel: $peminatan (dengan mataKuliah), $nilai (keyBy mata_kuliah_id), $dataAkademik (boleh null), $tabAktif (kode peminatan),
    $judulKhs (opsional, mis. "KHS terbaru"), $khsUrl (opsional; default KHS milik mahasiswa yang login)
--}}
<div class="space-y-5">
    <h3 class="text-base font-medium text-ink">Nilai mata kuliah wajib</h3>

    <div role="tablist" aria-label="Peminatan" class="flex h-10 gap-1 rounded-xl border border-[#eee] p-1">
        @foreach ($peminatan as $p)
            <button type="button" role="tab" id="tab-{{ $p->kode }}" aria-controls="panel-{{ $p->kode }}"
                aria-selected="{{ $p->kode === $tabAktif ? 'true' : 'false' }}" title="{{ $p->nama }}"
                class="flex-1 rounded-[9px] text-sm font-medium text-ink aria-selected:bg-brand aria-selected:text-white">{{ $p->kode }}</button>
        @endforeach
    </div>

    @foreach ($peminatan as $p)
        <div role="tabpanel" id="panel-{{ $p->kode }}" aria-labelledby="tab-{{ $p->kode }}"
            @class(['overflow-hidden rounded-2xl border border-[#eee]', 'hidden' => $p->kode !== $tabAktif])>
            <table class="w-full text-sm">
                <caption class="sr-only">Nilai mata kuliah wajib {{ $p->nama }}</caption>
                <thead class="bg-surface text-muted">
                    <tr class="divide-x divide-[#f5f5f5]">
                        <th scope="col" class="w-1/2 p-2.5 font-medium">Mata Kuliah</th>
                        <th scope="col" class="p-2.5 font-medium">Nilai</th>
                        <th scope="col" class="p-2.5 font-medium">Indeks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f5f5f5] border-t border-[#f5f5f5]">
                    @foreach ($p->mataKuliah as $mk)
                        @php($n = $nilai->get($mk->id))
                        <tr class="h-[57px] divide-x divide-[#f5f5f5]">
                            <td @class(['px-3 py-2.5', 'text-[#9a9ca3]' => ! $n])>
                                <p class="font-medium {{ $n ? 'text-ink' : '' }}">{{ $mk->nama }}</p>
                                <p class="mt-0.5 text-xs {{ $n ? 'text-muted' : '' }}">({{ $mk->kode }})</p>
                            </td>
                            @if ($n)
                                <td class="text-center font-medium text-ink">{{ $n->nilai }}</td>
                                <td class="text-center font-medium text-ink">{{ $n->indeks }}</td>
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

    @if ($dataAkademik)
        <div class="flex items-center gap-2 rounded-xl border border-[#eee] p-3">
            <x-icon name="file-pdf" size="46" />
            <div class="min-w-0 flex-1 text-xs">
                <p class="truncate font-semibold text-[#1f1f1f]">{{ $dataAkademik->khs_nama_file }}</p>
                <p class="mt-1 text-muted">Diunggah saat registrasi · {{ \Illuminate\Support\Number::fileSize($dataAkademik->khs_ukuran, 1) }}</p>
            </div>
            <a href="{{ $khsUrl ?? route('mahasiswa.khs') }}" target="_blank" rel="noopener" aria-label="Lihat KHS" class="rounded-full p-1 hover:bg-brand/5">
                <x-icon name="eye-blue" size="24" />
            </a>
        </div>
    @else
        <p class="rounded-xl border border-dashed border-[#e1e3e6] p-4 text-sm text-muted">
            Belum ada data KHS. Akun ini dibuat sebelum registrasi data akademik tersedia.
        </p>
    @endif
</div>
