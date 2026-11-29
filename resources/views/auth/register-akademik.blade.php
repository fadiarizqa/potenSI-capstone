<x-layouts.auth title="Nilai akademik" width="max-w-2xl">
    @php
        // Tab yang dibuka pertama: tab yang ada error-nya, kalau tidak ada ya tab pertama.
        $tabError = $peminatan->first(fn ($p) => $p->mataKuliah->contains(fn ($mk) => $errors->hasAny(["nilai.{$mk->id}", "indeks.{$mk->id}"])));
        $tabAktif = ($tabError ?? $peminatan->first())?->kode;
    @endphp

    <div class="mb-6 grid grid-cols-2 gap-2" aria-hidden="true">
        <span class="h-1 rounded-full bg-brand"></span>
        <span class="h-1 rounded-full bg-brand"></span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-muted">Satu langkah lagi!</p>
        <span class="shrink-0 rounded-full bg-brand/10 px-3 py-1 text-xs font-medium text-brand">Langkah 2/2</span>
    </div>
    <h1 class="mt-2 text-4xl font-medium tracking-tight">Unggah nilai akademik</h1>
    <p class="mt-4 text-sm text-muted">
        Isi nilai mata kuliah wajib yang sudah kamu ambil. Mata kuliah yang belum diambil sesuai angkatanmu
        (saat ini semester {{ $semester }}) otomatis dinonaktifkan.
    </p>

    <form method="POST" action="{{ route('register.akademik.store') }}" enctype="multipart/form-data" class="mt-6" novalidate>
        @csrf

        <div class="space-y-6 rounded-2xl bg-white p-5 shadow-sm">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="ipk" class="field-label">IPK</label>
                    <input id="ipk" name="ipk" type="number" step="0.01" min="0" max="4" value="{{ old('ipk') }}" required
                        placeholder="Contoh: 3.75" inputmode="decimal" class="field-input"
                        @error('ipk') aria-invalid="true" aria-describedby="ipk-error" @enderror>
                    @error('ipk') <p id="ipk-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sks_diambil" class="field-label">Jumlah SKS yang telah diambil</label>
                    <input id="sks_diambil" name="sks_diambil" type="number" min="0" max="200" value="{{ old('sks_diambil') }}" required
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
                        @php($punyaError = $p->mataKuliah->contains(fn ($mk) => $errors->hasAny(["nilai.{$mk->id}", "indeks.{$mk->id}"])))
                        <button type="button" role="tab" id="tab-{{ $p->kode }}" aria-controls="panel-{{ $p->kode }}"
                            aria-selected="{{ $p->kode === $tabAktif ? 'true' : 'false' }}" title="{{ $p->nama }}"
                            class="relative rounded-lg py-2 text-sm text-gray-700 aria-selected:bg-brand aria-selected:font-medium aria-selected:text-white">
                            {{ $p->kode }}
                            @if ($punyaError)
                                <span class="absolute top-1 right-1 size-1.5 rounded-full bg-red-500" aria-label="ada error"></span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @foreach ($peminatan as $p)
                    <div role="tabpanel" id="panel-{{ $p->kode }}" aria-labelledby="tab-{{ $p->kode }}"
                        @class(['mt-3 overflow-hidden rounded-xl border border-line', 'hidden' => $p->kode !== $tabAktif])>
                        <table class="w-full text-sm">
                            <caption class="sr-only">Nilai mata kuliah wajib {{ $p->nama }}</caption>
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
                                            <label for="nilai-{{ $mk->id }}" class="block">{{ $mk->nama }}</label>
                                            <span class="text-xs text-muted">({{ $mk->kode }}) · {{ $mk->sks }} SKS · Smt {{ $mk->semester }}</span>
                                            @error("nilai.{$mk->id}") <p class="field-error">{{ $message }}</p> @enderror
                                            @error("indeks.{$mk->id}") <p class="field-error">{{ $message }}</p> @enderror
                                        </td>
                                        @if ($aktif)
                                            <td class="px-2 py-2.5">
                                                <input id="nilai-{{ $mk->id }}" name="nilai[{{ $mk->id }}]" type="number" min="0" max="100"
                                                    value="{{ old("nilai.{$mk->id}") }}" placeholder="0-100" inputmode="numeric"
                                                    class="field-input px-3 py-2" @error("nilai.{$mk->id}") aria-invalid="true" @enderror>
                                            </td>
                                            <td class="px-2 py-2.5">
                                                <select name="indeks[{{ $mk->id }}]" aria-label="Indeks {{ $mk->nama }}"
                                                    class="field-input py-2 pr-8 pl-3 bg-position-[right_0.6rem_center]" @error("indeks.{$mk->id}") aria-invalid="true" @enderror>
                                                    <option value="">Pilih</option>
                                                    @foreach (config('potensi.daftar_indeks') as $indeks)
                                                        <option value="{{ $indeks }}" @selected(old("indeks.{$mk->id}") === $indeks)>{{ $indeks }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @else
                                            <td colspan="2" class="px-2 py-2.5">
                                                <span id="nilai-{{ $mk->id }}" class="block rounded-xl bg-gray-50 px-3 py-2 text-center text-xs">Belum diambil</span>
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
                <label for="khs" class="field-label">Unggah KHS</label>
                <label data-dropzone
                    @class([
                        'flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed px-4 py-6 text-center text-xs text-muted transition hover:border-brand data-[drag]:border-brand data-[drag]:bg-brand/5',
                        'border-red-500' => $errors->has('khs'),
                        'border-gray-300' => ! $errors->has('khs'),
                    ])>
                    <x-icon name="upload" size="24" />
                    <span data-dropzone-label>Seret dan lepas file di sini atau <span class="text-brand underline">pilih file</span></span>
                    <span>PDF, maks. 5 MB</span>
                    <input id="khs" name="khs" type="file" accept="application/pdf,.pdf" required class="sr-only"
                        @error('khs') aria-invalid="true" aria-describedby="khs-error" @enderror>
                </label>
                @error('khs')
                    <p id="khs-error" class="field-error">{{ $message }}</p>
                @else
                    <p class="field-hint">KHS akan digunakan Prodi untuk memverifikasi nilai yang kamu isi.</p>
                @enderror
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-4">
            <a href="{{ route('register') }}"
                class="inline-flex items-center justify-center rounded-xl border border-brand px-4 py-3 text-sm font-medium text-brand hover:bg-brand/5">Kembali</a>
            <button type="submit" class="btn-primary">Daftar</button>
        </div>
    </form>
</x-layouts.auth>
