{{--
    Form indeks mata kuliah per peminatan (registrasi & Perbarui data akademik).
    $registrasi: true di halaman registrasi (judul & teks bantuan menyesuaikan; deskripsi halaman sudah menjelaskan MK nonaktif)
    Navigasi peminatan berupa stepper (revisi M1); nomor berubah jadi ✓ setelah peminatan lengkap.
    $denganKhs : sertakan unggah KHS di bawah form (default true; registrasi menaruhnya di langkah terpisah)
    Revisi M1: setiap peminatan diberi penanda sudah/belum lengkap (dihitung di JS dari indeks yang dipilih).
--}}
@php
    $nilaiAwal ??= collect();
    $khsLama ??= null;
    $registrasi ??= false;
    $denganKhs ??= true;
    $tabError = $peminatan->first(fn ($p) => $p->mataKuliah->contains(fn ($mk) => $errors->has("indeks.{$mk->kode_mk}")));
    $tabAktif = $tabError?->kode_peminatan ?? ($tabAktif ?? $peminatan->first()?->kode_peminatan);
    $awal = fn ($mk, $kolom) => ($n = $nilaiAwal->get($mk->kode_mk)) && $n->sudah_diambil ? $n->{$kolom} : null;
@endphp

<div @class(['space-y-4' => $registrasi, 'space-y-6' => ! $registrasi]) data-form-akademik data-skala-indeks='@json(\App\Support\DataAkademik::skalaIndeks())'>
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

    <div class="space-y-4">
        <p class="text-sm font-medium text-gray-900">{{ $registrasi ? 'Unggah nilai tiap peminatan' : 'Indeks mata kuliah' }}</p>

        <div class="flex gap-3 rounded-xl bg-[#eff1ff] px-4 py-3 text-sm text-ink">
            <x-icon name="info-circle" size="20" class="mt-px" />
            <p>
                Isi indeks di <span class="font-semibold">semua {{ $peminatan->count() }} peminatan</span>, bukan hanya peminatan yang kamu minati, karena semua mata kuliah wajib ikut dihitung.
                Peminatan bertanda <span class="font-semibold text-brand">✓</span> sudah lengkap.
                @unless ($registrasi) Mata kuliah yang belum kamu ambil sesuai angkatanmu otomatis dinonaktifkan. @endunless
            </p>
        </div>

        <div role="tablist" aria-label="Peminatan" class="flex items-start justify-center gap-1 overflow-x-auto pb-1">
            @foreach ($peminatan as $p)
                @php($punyaError = $p->mataKuliah->contains(fn ($mk) => $errors->has("indeks.{$mk->kode_mk}")))
                @if (! $loop->first)
                    <span aria-hidden="true" data-garis-peminatan="{{ $peminatan[$loop->index - 1]->kode_peminatan }}"
                        class="mt-4 block h-0 w-6 shrink-0 border-t-[1.5px] border-garis transition sm:w-8 data-[terisi]:border-brand"></span>
                @endif
                <button type="button" role="tab" id="tab-{{ $p->kode_peminatan }}" aria-controls="panel-{{ $p->kode_peminatan }}"
                    aria-selected="{{ $p->kode_peminatan === $tabAktif ? 'true' : 'false' }}" title="{{ $p->nama_peminatan }}"
                    data-peminatan="{{ $p->kode_peminatan }}" class="langkah-peminatan group">
                    <span class="langkah-peminatan-bulat">
                        <span class="group-data-[terisi]:hidden">{{ $loop->iteration }}</span>
                        <span class="hidden group-data-[terisi]:inline" aria-hidden="true">✓</span>
                    </span>
                    <span class="text-sm font-medium text-[#1f1f1f] sm:text-base">{{ $p->kode_peminatan }}</span>
                    <span class="sr-only" data-status-peminatan>belum lengkap</span>
                    @if ($punyaError)
                        <span class="absolute top-0 right-3 size-2 rounded-full bg-red-500" aria-label="ada error"></span>
                    @endif
                </button>
            @endforeach
        </div>

        @foreach ($peminatan as $p)
            <div role="tabpanel" id="panel-{{ $p->kode_peminatan }}" aria-labelledby="tab-{{ $p->kode_peminatan }}" data-panel-peminatan="{{ $p->kode_peminatan }}"
                @class(['overflow-hidden rounded-2xl border border-garis', 'hidden' => $p->kode_peminatan !== $tabAktif])>
                <table class="w-full text-sm">
                    <caption class="sr-only">Nilai mata kuliah wajib {{ $p->nama_peminatan }}</caption>
                    <thead class="bg-[#fafafa] text-muted">
                        <tr class="divide-x divide-garis">
                            <th scope="col" class="p-2.5 text-center font-medium">Mata Kuliah</th>
                            <th scope="col" class="w-[164px] p-2.5 font-medium">Indeks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-garis border-t border-garis">
                        @foreach ($p->mataKuliah as $mk)
                            @php($aktif = $mk->sudahBisaDiambil($semester))
                            <tr class="h-[57px] divide-x divide-garis">
                                <td @class(['px-3 py-2.5', 'text-[#9a9ca3]' => ! $aktif])>
                                    <label for="indeks-{{ $mk->kode_mk }}" @class(['block font-medium', 'text-ink' => $aktif])>{{ $mk->nama_mk }}</label>
                                    <span @class(['text-xs', 'text-muted' => $aktif])>({{ $mk->kode_mk }}) · {{ $mk->sks ?? '–' }} SKS · Smt {{ $mk->semester ?? '–' }}</span>
                                    @error("indeks.{$mk->kode_mk}") <p class="field-error">{{ $message }}</p> @enderror
                                </td>
                                <td class="px-3 py-2.5">
                                    @if ($aktif)
                                        @php($indeksTerpilih = old("indeks.{$mk->kode_mk}", $awal($mk, 'indeks')))
                                        <select id="indeks-{{ $mk->kode_mk }}" name="indeks[{{ $mk->kode_mk }}]" data-sks="{{ $mk->sks ?? 0 }}"
                                            class="field-input mx-auto h-10 w-[116px] rounded-lg py-0 pr-8 pl-3 text-sm font-medium shadow-none bg-position-[right_0.75rem_center]" @error("indeks.{$mk->kode_mk}") aria-invalid="true" @enderror>
                                            <option value="">Pilih</option>
                                            @foreach (config('potensi.daftar_indeks') as $indeks)
                                                <option value="{{ $indeks }}" @selected($indeksTerpilih === $indeks)>{{ $indeks }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <span id="indeks-{{ $mk->kode_mk }}" class="mx-auto flex h-10 w-[116px] items-center justify-center rounded-lg bg-surface text-sm text-[#9a9ca3]">Belum diambil</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
        <p @class(['field-hint', 'hidden' => $registrasi])>Pilih indeks sesuai KHS. Biarkan "Pilih" untuk mata kuliah yang belum kamu ambil (mahasiswa baru boleh mengosongkan semuanya).</p>
    </div>

    @if ($denganKhs)
        @include('mahasiswa._form-khs')
    @endif
</div>
