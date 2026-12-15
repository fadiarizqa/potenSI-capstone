@php
    $nilaiAwal ??= collect();
    $khsLama ??= null;
    $tabError = $peminatan->first(fn ($p) => $p->mataKuliah->contains(fn ($mk) => $errors->has("indeks.{$mk->kode_mk}")));
    $tabAktif = $tabError?->kode_peminatan ?? ($tabAktif ?? $peminatan->first()?->kode_peminatan);
    $awal = fn ($mk, $kolom) => ($n = $nilaiAwal->get($mk->kode_mk)) && $n->sudah_diambil ? $n->{$kolom} : null;
@endphp

<div class="space-y-6" data-form-akademik data-skala-indeks='@json(\App\Support\DataAkademik::skalaIndeks())'>
    <p class="text-xs text-muted"><x-wajib /> wajib diisi</p>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="ipk" class="field-label">IPK <span class="font-normal text-muted">(dihitung otomatis)</span></label>
            <input id="ipk" type="text" value="{{ isset($ipkAwal) ? number_format((float) $ipkAwal, 2) : '' }}" readonly
                placeholder="Terisi setelah indeks dipilih" class="field-input" aria-describedby="ipk-hint" data-ipk>
            <p id="ipk-hint" class="field-hint">Σ(indeks × SKS) ÷ Σ SKS dari mata kuliah yang kamu isi. A = 4, AB = 3,5, B = 3, BC = 2,5, C = 2, D = 1, E = 0.</p>
        </div>
        <div>
            <label for="sks_diambil" class="field-label">Jumlah SKS <span class="font-normal text-muted">(dihitung otomatis)</span></label>
            <input id="sks_diambil" type="text" value="{{ ($sksAwal ?? 0) > 0 ? $sksAwal.' SKS' : '' }}" readonly
                placeholder="Terisi setelah indeks dipilih" class="field-input" aria-describedby="sks-hint" data-sks-total>
            <p id="sks-hint" class="field-hint">Total SKS mata kuliah yang kamu isi indeksnya. Bertambah otomatis setiap kamu memilih indeks.</p>
        </div>
    </div>

    <div>
        <p class="field-label">Indeks mata kuliah</p>

        <div role="tablist" aria-label="Peminatan" class="grid grid-cols-5 gap-1 rounded-xl border border-line p-1">
            @foreach ($peminatan as $p)
                @php($punyaError = $p->mataKuliah->contains(fn ($mk) => $errors->has("indeks.{$mk->kode_mk}")))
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
                            <th scope="col" class="w-28 px-2 py-2.5 font-normal">Indeks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($p->mataKuliah as $mk)
                            @php($aktif = $mk->sudahBisaDiambil($semester))
                            <tr @class(['text-gray-400' => ! $aktif])>
                                <td class="px-4 py-2.5">
                                    <label for="indeks-{{ $mk->kode_mk }}" class="block">{{ $mk->nama_mk }}</label>
                                    <span class="text-xs text-muted">({{ $mk->kode_mk }}) · {{ $mk->sks ?? '–' }} SKS · Smt {{ $mk->semester ?? '–' }}</span>
                                    @error("indeks.{$mk->kode_mk}") <p class="field-error">{{ $message }}</p> @enderror
                                </td>
                                @if ($aktif)
                                    <td class="px-2 py-2.5">
                                        @php($indeksTerpilih = old("indeks.{$mk->kode_mk}", $awal($mk, 'indeks')))
                                        <select id="indeks-{{ $mk->kode_mk }}" name="indeks[{{ $mk->kode_mk }}]" data-sks="{{ $mk->sks ?? 0 }}"
                                            class="field-input py-2 pr-8 pl-3 bg-position-[right_0.6rem_center]" @error("indeks.{$mk->kode_mk}") aria-invalid="true" @enderror>
                                            <option value="">Pilih</option>
                                            @foreach (config('potensi.daftar_indeks') as $indeks)
                                                <option value="{{ $indeks }}" @selected($indeksTerpilih === $indeks)>{{ $indeks }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @else
                                    <td class="px-2 py-2.5">
                                        <span id="indeks-{{ $mk->kode_mk }}" class="block rounded-xl bg-gray-50 px-3 py-2 text-center text-xs">Belum diambil</span>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
        <p class="field-hint">Pilih indeks sesuai KHS. Biarkan "Pilih" untuk mata kuliah yang belum kamu ambil (mahasiswa baru boleh mengosongkan semuanya).</p>
    </div>

    <div>
        <label for="khs" class="field-label">{{ $khsLama ? 'KHS' : 'Unggah KHS' }}
            @unless ($khsLama)
                <span data-khs-wajib @class(['hidden' => $nilaiAwal->where('sudah_diambil', true)->isEmpty() && ! array_filter((array) old('indeks', []))])><x-wajib /></span>
            @endunless
        </label>
        @if ($khsLama)
            {{-- KHS yang sudah dikirim tetap dipakai, kecuali mahasiswa memilih "Ganti file". --}}
            <div data-khs-lama @class(['flex items-center gap-3 rounded-xl border border-[#eee] p-3', 'hidden' => $errors->has('khs')])>
                <x-icon name="file-pdf" size="40" />
                <div class="min-w-0 flex-1 text-xs">
                    <p class="truncate font-semibold text-ink">{{ $khsLama->nama_file }}</p>
                    <p class="mt-1 text-muted">Diunggah {{ $khsLama->tanggal_unggah?->locale('id')->translatedFormat('j M Y') }} · {{ $khsLama->ukuranLabel() }} · tetap dipakai</p>
                </div>
                <a href="{{ route('mahasiswa.khs') }}" target="_blank" rel="noopener" aria-label="Lihat KHS saat ini" class="rounded-full p-1 hover:bg-brand/5">
                    <x-icon name="eye-blue" size="24" />
                </a>
                <button type="button" data-ganti-khs class="shrink-0 rounded-full border border-brand px-3.5 py-1.5 text-xs font-medium text-brand transition hover:bg-brand/5">Ganti file</button>
            </div>
        @endif
        <div data-khs-baru @class(['hidden' => $khsLama && ! $errors->has('khs')])>
        @if ($khsLama)
            <div class="mb-2 flex items-center justify-between text-xs text-muted">
                <span>KHS baru akan menggantikan <span class="font-medium text-ink">{{ $khsLama->nama_file }}</span>.</span>
                <button type="button" data-batal-ganti-khs class="font-medium text-brand hover:underline">Batal, pakai KHS lama</button>
            </div>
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
            <input id="khs" name="khs" type="file" accept="{{ \App\Models\Dokumen::acceptAttr() }}" class="sr-only"
                @error('khs') aria-invalid="true" aria-describedby="khs-error" @enderror>
        </label>
        </div>
        @error('khs')
            <p id="khs-error" class="field-error">{{ $message }}</p>
        @else
            <p class="field-hint">{{ $khsLama ? 'Ganti file hanya kalau ada KHS terbaru (misalnya setelah semester baru).' : 'Wajib kalau ada mata kuliah yang kamu isi indeksnya.' }} KHS dipakai Prodi untuk memverifikasi indeks tersebut.</p>
        @enderror
    </div>
</div>
