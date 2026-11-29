{{--
    Satu blok kegiatan (Figma: "Kegiatan 1 (tersimpan)" untuk ringkasan, "Kegiatan 2 (sedang diisi)" untuk editor).
    Variabel: $key (kunci unik / "__KEY__" di template), $data (nilai lama), $kategori (dengan rubrik), $rubrikPerKategori,
    $hardSkill, $softSkill (Kompetensi), $maksPendukung (['hard' => n, 'soft' => n])
    Opsional (resubmit): $data['id'] = id kegiatan lama, $buktiLama = ['nama' => ..., 'ukuran' => ...], $tombolSelesai = true
    Nomor "Kegiatan n", ringkasan, buka/tutup, dan hapus diatur JS (resources/js/app.js → "Kegiatan non-akademik").
--}}
@php
    $n = "kegiatan[$key]";
    $e = fn (string $f) => "kegiatan.$key.$f";
    $v = fn (string $f) => $data[$f] ?? null;
    $adaError = $errors->has("kegiatan.$key.*");
    $buktiLama ??= null; // file bukti yang sudah tersimpan (kegiatan lama saat resubmit)
    $tombolSelesai ??= false;
@endphp

<div data-kegiatan data-key="{{ $key }}" @if ($adaError) data-ada-error @endif>
    {{-- Ringkasan (tampil saat blok ditutup) --}}
    <div data-ringkasan class="hidden items-center gap-3 rounded-xl border border-[#eee] bg-white px-4 py-3.5">
        <span data-nomor class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand"></span>
        <div class="min-w-0 flex-1">
            <p data-ringkasan-judul class="truncate text-sm font-medium text-ink"></p>
            <p data-ringkasan-meta class="truncate text-xs text-muted"></p>
        </div>
        <button type="button" data-edit-kegiatan aria-label="Ubah kegiatan" class="rounded-md p-0.5 hover:bg-brand/5"><x-icon name="edit" size="24" /></button>
        <button type="button" data-hapus-kegiatan aria-label="Hapus kegiatan" class="rounded-md p-0.5 hover:bg-red-50"><x-icon name="trash" size="24" /></button>
    </div>

    {{-- Editor --}}
    <fieldset data-editor class="space-y-5 rounded-2xl border-[1.5px] border-brand bg-white p-5">
        <legend class="sr-only">Data kegiatan</legend>
        @if ($v('id')) <input type="hidden" name="{{ $n }}[id]" value="{{ $v('id') }}"> @endif
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span data-nomor class="grid size-8 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand"></span>
                <span data-judul-editor class="text-base font-medium text-ink"></span>
            </div>
            <button type="button" data-hapus-kegiatan aria-label="Hapus kegiatan" class="rounded-md p-0.5 hover:bg-red-50"><x-icon name="trash" size="24" /></button>
        </div>

        <div>
            <label for="k-{{ $key }}-kategori" class="field-label">Kategori kegiatan</label>
            <select id="k-{{ $key }}-kategori" name="{{ $n }}[kategori]" data-field="kategori" required class="field-input" @error($e('kategori')) aria-invalid="true" @enderror>
                <option value="" @selected(! $v('kategori'))>Pilih kategori</option>
                @foreach ($kategori as $kat)
                    <option value="{{ $kat->kode_kategori }}" @selected($v('kategori') === $kat->kode_kategori)>{{ $kat->nama_kategori }}</option>
                @endforeach
            </select>
            @error($e('kategori'))
                <p class="field-error">{{ $message }}</p>
            @else
                <p class="field-hint">Magang, sertifikasi, lomba, pelatihan/bootcamp, atau seminar/webinar.</p>
            @enderror
        </div>

        <div>
            @php($rubrik = $rubrikPerKategori[$v('kategori')] ?? collect())
            <label for="k-{{ $key }}-skor" class="field-label">Tingkat/capaian kegiatan</label>
            {{-- Opsinya diisi ulang oleh JS saat kategori berubah (rubrik dari tabel kategori_kegiatan_skor) --}}
            <select id="k-{{ $key }}-skor" name="{{ $n }}[skor]" data-field="skor" required class="field-input" @disabled($rubrik->isEmpty()) @error($e('skor')) aria-invalid="true" @enderror>
                <option value="" @selected(! $v('skor'))>{{ $rubrik->isEmpty() ? 'Pilih kategori dulu' : 'Pilih tingkat/capaian' }}</option>
                @foreach ($rubrik as $r)
                    <option value="{{ $r['id'] }}" @selected((int) $v('skor') === $r['id'])>{{ $r['nama'] }}</option>
                @endforeach
            </select>
            @error($e('skor'))
                <p class="field-error">{{ $message }}</p>
            @else
                <p class="field-hint">Skor sesuai rubrik kategori, diverifikasi Prodi lewat bukti kegiatan.</p>
            @enderror
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="k-{{ $key }}-nama" class="field-label">Nama kegiatan</label>
                <input id="k-{{ $key }}-nama" name="{{ $n }}[nama]" data-field="nama" type="text" value="{{ $v('nama') }}" required
                    placeholder="Contoh: Sertifikasi System Analyst" class="field-input" @error($e('nama')) aria-invalid="true" @enderror>
                @error($e('nama')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="k-{{ $key }}-penyelenggara" class="field-label">Penyelenggara</label>
                <input id="k-{{ $key }}-penyelenggara" name="{{ $n }}[penyelenggara]" data-field="penyelenggara" type="text" value="{{ $v('penyelenggara') }}" required
                    placeholder="Contoh: BNSP" class="field-input" @error($e('penyelenggara')) aria-invalid="true" @enderror>
                @error($e('penyelenggara')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="k-{{ $key }}-mulai" class="field-label">Tanggal mulai</label>
                <input id="k-{{ $key }}-mulai" name="{{ $n }}[tanggal_mulai]" data-field="tanggal_mulai" type="date" value="{{ $v('tanggal_mulai') }}" required
                    class="field-input" @error($e('tanggal_mulai')) aria-invalid="true" @enderror>
                @error($e('tanggal_mulai')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="k-{{ $key }}-selesai" class="field-label">Tanggal selesai <span class="font-normal text-muted">(kosongkan jika 1 hari)</span></label>
                <input id="k-{{ $key }}-selesai" name="{{ $n }}[tanggal_selesai]" type="date" value="{{ $v('tanggal_selesai') }}"
                    class="field-input" @error($e('tanggal_selesai')) aria-invalid="true" @enderror>
                @error($e('tanggal_selesai')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach (['hard' => ['Hard Skill Utama', $hardSkill, 'Pilih 1 hard skill utama'], 'soft' => ['Soft Skill Utama', $softSkill, 'Pilih 1 soft skill utama']] as $jenis => [$label, $daftar, $placeholder])
                <div>
                    <label for="k-{{ $key }}-{{ $jenis }}-utama" class="field-label">{{ $label }}</label>
                    <select id="k-{{ $key }}-{{ $jenis }}-utama" name="{{ $n }}[{{ $jenis }}_utama]" required class="field-input" @error($e("{$jenis}_utama")) aria-invalid="true" @enderror>
                        <option value="" @selected(! $v("{$jenis}_utama"))>{{ $placeholder }}</option>
                        @foreach ($daftar as $skill)
                            <option value="{{ $skill->kode_kompetensi }}" @selected($v("{$jenis}_utama") === $skill->kode_kompetensi)>{{ $skill->nama_kompetensi }}</option>
                        @endforeach
                    </select>
                    @error($e("{$jenis}_utama")) <p class="field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            @include('mahasiswa.profil-karier._pendukung', [
                'name' => "{$n}[hard_pendukung][]", 'id' => "k-$key-hard-pendukung", 'label' => 'Hard Skill yang Mendukung',
                'skills' => $hardSkill, 'terpilih' => $v('hard_pendukung') ?? [], 'utamaId' => "k-$key-hard-utama", 'maks' => $maksPendukung['hard'],
            ])
            @include('mahasiswa.profil-karier._pendukung', [
                'name' => "{$n}[soft_pendukung][]", 'id' => "k-$key-soft-pendukung", 'label' => 'Soft Skill yang Mendukung',
                'skills' => $softSkill, 'terpilih' => $v('soft_pendukung') ?? [], 'utamaId' => "k-$key-soft-utama", 'maks' => $maksPendukung['soft'],
            ])
        </div>

        {{-- Bukti: area unggah, berganti jadi kartu file setelah dipilih --}}
        <div data-bukti @if ($buktiLama) data-bukti-lama @endif>
            <span class="field-label">Bukti kegiatan</span>
            <label for="k-{{ $key }}-bukti" data-bukti-kosong
                @class([
                    'hidden' => $buktiLama,
                    'flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed px-4 py-6 text-center text-xs text-muted transition hover:border-brand data-[drag]:border-brand data-[drag]:bg-brand/5',
                    'border-red-500' => $errors->has($e('bukti')),
                    'border-gray-300' => ! $errors->has($e('bukti')),
                ])>
                <x-icon name="upload" size="24" />
                <span>Seret dan lepas file di sini atau <span class="text-brand underline">pilih file</span></span>
                <span>{{ \App\Models\Dokumen::labelAturan() }}</span>
            </label>
            <div data-bukti-terisi @class(['items-center gap-2 rounded-xl border border-[#eee] p-3', 'flex' => $buktiLama, 'hidden' => ! $buktiLama])>
                <x-icon name="file-pdf" size="46" />
                <div class="min-w-0 flex-1 text-xs">
                    <p data-bukti-nama class="truncate font-semibold text-[#1f1f1f]">{{ $buktiLama['nama'] ?? '' }}</p>
                    <p data-bukti-ukuran class="mt-1 text-muted">{{ $buktiLama ? $buktiLama['ukuran'].' · sudah diunggah' : '' }}</p>
                </div>
                <label for="k-{{ $key }}-bukti" aria-label="Ganti file bukti" class="cursor-pointer rounded-md p-0.5 hover:bg-brand/5"><x-icon name="edit-broken" size="24" /></label>
            </div>
            <input id="k-{{ $key }}-bukti" name="{{ $n }}[bukti]" type="file" accept="{{ \App\Models\Dokumen::acceptAttr() }}" @unless ($buktiLama) required @endunless class="sr-only" data-bukti-input>
            @error($e('bukti'))
                <p class="field-error">{{ $message }}</p>
            @else
                <p class="mt-2 text-[10px] text-muted">Unggah sertifikat, surat keterangan, atau dokumentasi kegiatan untuk diverifikasi Prodi.</p>
            @enderror
        </div>

        @if ($tombolSelesai)
            <div class="flex justify-end">
                <button type="button" data-selesai-kegiatan class="btn-primary w-auto px-4 py-2.5">Simpan perubahan</button>
            </div>
        @endif
    </fieldset>
</div>
