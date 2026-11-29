{{--
    Form data akademik: IPK, jumlah SKS, nilai MK wajib (tab per peminatan), unggah KHS.
    Dipakai Registrasi langkah 2 dan Resubmit (pengajuan ditolak).
    Variabel: $peminatan (dengan mataKuliah), $semester, $tabAktif (kode peminatan, opsional),
    $nilaiAwal (keyBy kode_mk, opsional), $ipkAwal, $sksAwal (opsional), $khsLama (Dokumen, opsional = KHS boleh tidak diganti)
--}}
@php
    $nilaiAwal ??= collect();
    $khsLama ??= null;
    // Tab yang dibuka pertama: tab yang ada error-nya, kalau tidak, tab pilihan / pertama.
    $tabError = $peminatan->first(fn ($p) => $p->mataKuliah->contains(fn ($mk) => $errors->hasAny(["nilai.{$mk->kode_mk}", "indeks.{$mk->kode_mk}"])));
    $tabAktif = $tabError?->kode_peminatan ?? ($tabAktif ?? $peminatan->first()?->kode_peminatan);
    $awal = fn ($mk, $kolom) => ($n = $nilaiAwal->get($mk->kode_mk)) && $n->sudah_diambil ? $n->{$kolom} : null;
@endphp

<div class="space-y-6">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="ipk" class="field-label">IPK</label>
            <input id="ipk" name="ipk" type="number" step="0.01" min="0" max="4" value="{{ old('ipk', $ipkAwal ?? null) }}" required
                placeholder="Contoh: 3.75" inputmode="decimal" class="field-input"
                @error('ipk') aria-invalid="true" aria-describedby="ipk-error" @enderror>
            @error('ipk') <p id="ipk-error" class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="sks_diambil" class="field-label">Jumlah SKS yang telah diambil</label>
            <input id="sks_diambil" name="sks_diambil" type="number" min="0" max="200" value="{{ old('sks_diambil', $sksAwal ?? null) }}" required
                placeholder="Contoh: 100" inputmode="numeric" class="field-input"
                @error('sks_diambil') aria-invalid="true" aria-describedby="sks-error" @enderror>
            @error('sks_diambil') <p id="sks-error" class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <p class="field-label">Unggah Nilai</p>

        {{-- Tab peminatan --}}
        <div role="tablist" aria-label="Peminatan" class="grid grid-cols-5 gap-1 rounded-xl border border-line p-1">
            @foreach ($peminatan as $p)
                @php($punyaError = $p->mataKuliah->contains(fn ($mk) => $errors->hasAny(["nilai.{$mk->kode_mk}", "indeks.{$mk->kode_mk}"])))
                <button type="button" role="tab" id="tab-{{ $p->kode_peminatan }}" aria-controls="panel-{{ $p->kode_peminatan }}"
                    aria-selected="{{ $p->kode_peminatan === $tabAktif ? 'true' : 'false' }}" title="{{ $p->nama_peminatan }}"
                    class="relative rounded-lg py-2 text-sm text-gray-700 aria-selected:bg-brand aria-selected:font-medium aria-selected:text-white">
                    {{ $p->kode_peminatan }}
                    @if ($punyaError)
                        <span class="absolute top-1 right-1 size-1.5 rounded-full bg-red-500" aria-label="ada error"></span>
                    @endif
                </button>
            @endforeach
        </div>

        @foreach ($peminatan as $p)
            <div role="tabpanel" id="panel-{{ $p->kode_peminatan }}" aria-labelledby="tab-{{ $p->kode_peminatan }}"
                @class(['mt-3 overflow-hidden rounded-xl border border-line', 'hidden' => $p->kode_peminatan !== $tabAktif])>
                <table class="w-full text-sm">
                    <caption class="sr-only">Nilai mata kuliah wajib {{ $p->nama_peminatan }}</caption>
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 text-left font-normal">Mata Kuliah</th>
                            <th scope="col" class="w-28 px-2 py-2.5 font-normal">Nilai</th>
                            <th scope="col" class="w-24 px-2 py-2.5 font-normal">Indeks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($p->mataKuliah as $mk)
                            @php($aktif = $mk->sudahBisaDiambil($semester))
                            <tr @class(['text-gray-400' => ! $aktif])>
                                <td class="px-4 py-2.5">
                                    <label for="nilai-{{ $mk->kode_mk }}" class="block">{{ $mk->nama_mk }}</label>
                                    <span class="text-xs text-muted">({{ $mk->kode_mk }}) · {{ $mk->sks ?? '–' }} SKS · Smt {{ $mk->semester ?? '–' }}</span>
                                    @error("nilai.{$mk->kode_mk}") <p class="field-error">{{ $message }}</p> @enderror
                                    @error("indeks.{$mk->kode_mk}") <p class="field-error">{{ $message }}</p> @enderror
                                </td>
                                @if ($aktif)
                                    <td class="px-2 py-2.5">
                                        <input id="nilai-{{ $mk->kode_mk }}" name="nilai[{{ $mk->kode_mk }}]" type="number" min="0" max="100"
                                            value="{{ old("nilai.{$mk->kode_mk}", $awal($mk, 'nilai_angka')) }}" placeholder="0-100" inputmode="numeric"
                                            class="field-input px-3 py-2" @error("nilai.{$mk->kode_mk}") aria-invalid="true" @enderror>
                                    </td>
                                    <td class="px-2 py-2.5">
                                        @php($indeksTerpilih = old("indeks.{$mk->kode_mk}", $awal($mk, 'indeks')))
                                        <select name="indeks[{{ $mk->kode_mk }}]" aria-label="Indeks {{ $mk->nama_mk }}"
                                            class="field-input py-2 pr-8 pl-3 bg-position-[right_0.6rem_center]" @error("indeks.{$mk->kode_mk}") aria-invalid="true" @enderror>
                                            <option value="">Pilih</option>
                                            @foreach (config('potensi.daftar_indeks') as $indeks)
                                                <option value="{{ $indeks }}" @selected($indeksTerpilih === $indeks)>{{ $indeks }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @else
                                    <td colspan="2" class="px-2 py-2.5">
                                        <span id="nilai-{{ $mk->kode_mk }}" class="block rounded-xl bg-gray-50 px-3 py-2 text-center text-xs">Belum diambil</span>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
        <p class="field-hint">Isi nilai dan indeks sesuai KHS. Kosongkan keduanya untuk mata kuliah yang belum kamu ambil.</p>
    </div>

    <div>
        <label for="khs" class="field-label">Unggah KHS @if ($khsLama) <span class="font-normal text-muted">(opsional, kosongkan untuk memakai KHS lama)</span> @endif</label>
        @if ($khsLama)
            <p class="mb-2 text-xs text-muted">KHS saat ini: <span class="font-medium text-ink">{{ $khsLama->nama_file }}</span> · {{ $khsLama->ukuranLabel() }}</p>
        @endif
        <label data-dropzone
            @class([
                'flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed px-4 py-6 text-center text-xs text-muted transition hover:border-brand data-[drag]:border-brand data-[drag]:bg-brand/5',
                'border-red-500' => $errors->has('khs'),
                'border-gray-300' => ! $errors->has('khs'),
            ])>
            <x-icon name="upload" size="24" />
            <span data-dropzone-label>Seret dan lepas file di sini atau <span class="text-brand underline">pilih file</span></span>
            <span>{{ \App\Models\Dokumen::labelAturan() }}</span>
            <input id="khs" name="khs" type="file" accept="{{ \App\Models\Dokumen::acceptAttr() }}" @unless ($khsLama) required @endunless class="sr-only"
                @error('khs') aria-invalid="true" aria-describedby="khs-error" @enderror>
        </label>
        @error('khs')
            <p id="khs-error" class="field-error">{{ $message }}</p>
        @else
            <p class="field-hint">KHS akan digunakan Prodi untuk memverifikasi nilai yang kamu isi.</p>
        @enderror
    </div>
</div>
