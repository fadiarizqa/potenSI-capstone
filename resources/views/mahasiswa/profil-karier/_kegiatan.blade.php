@php
    $n = "kegiatan[$key]";
    $e = fn (string $f) => "kegiatan.$key.$f";
    $v = fn (string $f) => $data[$f] ?? null;
    $adaError = $errors->has("kegiatan.$key.*");
    $buktiLama ??= null;
    $tombolSelesai ??= false;
@endphp

<div data-kegiatan data-key="{{ $key }}" class="scroll-mt-6" @if ($adaError) data-ada-error @endif>
    <div data-ringkasan class="hidden items-center gap-3 rounded-xl border border-garis bg-white px-4 py-3.5">
        <span data-nomor class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand"></span>
        <div class="min-w-0 flex-1">
            <p data-ringkasan-judul class="truncate text-sm font-medium text-ink"></p>
            <p data-ringkasan-meta class="truncate text-xs text-muted"></p>
        </div>
        <button type="button" data-edit-kegiatan aria-label="Ubah kegiatan" class="rounded-md p-0.5 hover:bg-brand/5"><x-icon name="edit" size="24" /></button>
        <button type="button" data-hapus-kegiatan aria-label="Hapus kegiatan" class="rounded-md p-0.5 hover:bg-red-50"><x-icon name="trash" size="24" /></button>
    </div>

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
            <label for="k-{{ $key }}-kategori" class="field-label">Kategori kegiatan <x-wajib /></label>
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
            <label for="k-{{ $key }}-skor" class="field-label">Tingkat/capaian kegiatan <x-wajib /></label>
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
                <label for="k-{{ $key }}-nama" class="field-label">Nama kegiatan <x-wajib /></label>
                <input id="k-{{ $key }}-nama" name="{{ $n }}[nama]" data-field="nama" type="text" value="{{ $v('nama') }}" required
                    placeholder="Contoh: Sertifikasi System Analyst" class="field-input" @error($e('nama')) aria-invalid="true" @enderror>
                @error($e('nama')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="k-{{ $key }}-penyelenggara" class="field-label">Penyelenggara <x-wajib /></label>
                <input id="k-{{ $key }}-penyelenggara" name="{{ $n }}[penyelenggara]" data-field="penyelenggara" type="text" value="{{ $v('penyelenggara') }}" required
                    placeholder="Contoh: BNSP" class="field-input" @error($e('penyelenggara')) aria-invalid="true" @enderror>
                @error($e('penyelenggara')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="k-{{ $key }}-mulai" class="field-label">Tanggal mulai <x-wajib /></label>
                <input id="k-{{ $key }}-mulai" name="{{ $n }}[tanggal_mulai]" data-field="tanggal_mulai" type="date" value="{{ $v('tanggal_mulai') }}" required
                    class="field-input" @error($e('tanggal_mulai')) aria-invalid="true" @enderror>
                @error($e('tanggal_mulai')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="k-{{ $key }}-selesai" class="field-label">Tanggal selesai <span class="font-normal text-muted">(kosongkan jika 1 hari)</span></label>
                <input id="k-{{ $key }}-selesai" name="{{ $n }}[tanggal_selesai]" data-field="tanggal_selesai" type="date" value="{{ $v('tanggal_selesai') }}"
                    class="field-input" @error($e('tanggal_selesai')) aria-invalid="true" @enderror>
                @error($e('tanggal_selesai')) <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <p data-durasi-magang data-aturan='@json(config('potensi.durasi_magang'))' aria-live="polite" class="field-hint -mt-1 hidden sm:col-span-2"></p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            @foreach (['hard' => ['Hard Skill Utama', $hardSkill, 'Pilih 1 hard skill utama'], 'soft' => ['Soft Skill Utama', $softSkill, 'Pilih 1 soft skill utama']] as $jenis => [$label, $daftar, $placeholder])
                <div>
                    <label for="k-{{ $key }}-{{ $jenis }}-utama" class="field-label">{{ $label }} <x-wajib /></label>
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

        <div data-bukti @if ($buktiLama) data-bukti-lama @endif>
            <span class="field-label">Bukti kegiatan @unless ($buktiLama) <x-wajib /> @endunless</span>
            <label for="k-{{ $key }}-bukti" data-bukti-kosong
                @class([
                    'hidden' => $buktiLama,
                    'flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed px-4 py-6 text-center text-xs text-muted transition hover:border-brand data-[drag]:border-brand data-[drag]:bg-brand/5',
                    'border-red-500' => $errors->has($e('bukti')),
                    'border-garis' => ! $errors->has($e('bukti')),
                ])>
                <x-icon name="upload" size="24" />
                <span>Seret dan lepas file di sini atau <span class="text-brand underline">pilih file</span></span>
                <span>{{ \App\Models\Dokumen::labelAturan() }}</span>
            </label>
            <div data-bukti-terisi @class(['items-center gap-2 rounded-xl border border-garis p-3', 'flex' => $buktiLama, 'hidden' => ! $buktiLama])>
                <x-icon name="file-pdf" size="46" />
                <div class="min-w-0 flex-1 text-xs">
                    <p data-bukti-nama class="truncate font-semibold text-[#1f1f1f]">{{ $buktiLama['nama'] ?? '' }}</p>
                    <p data-bukti-ukuran class="mt-1 text-muted">{{ $buktiLama ? $buktiLama['ukuran'].' · sudah diunggah' : '' }}</p>
                </div>
                {{-- Revisi M6: pratinjau bukti (file baru dari perangkat, atau file lama dari server). --}}
                <button type="button" data-pratinjau data-pratinjau-input="k-{{ $key }}-bukti" aria-label="Pratinjau bukti" title="Pratinjau"
                    @if ($buktiLama['url'] ?? null) data-pratinjau-url="{{ $buktiLama['url'] }}" data-pratinjau-nama="{{ $buktiLama['nama'] }}" @endif
                    class="rounded-md p-0.5 hover:bg-brand/5"><x-icon name="eye-blue" size="24" /></button>
                <label for="k-{{ $key }}-bukti" aria-label="Ganti file bukti" title="Ganti file" class="cursor-pointer rounded-md p-0.5 hover:bg-brand/5"><x-icon name="edit-broken" size="24" /></label>
            </div>
            <input id="k-{{ $key }}-bukti" name="{{ $n }}[bukti]" type="file" accept="{{ \App\Models\Dokumen::acceptAttr() }}" @unless ($buktiLama) required @endunless class="sr-only" data-bukti-input>
            @error($e('bukti'))
                <p class="field-error">{{ $message }}</p>
            @else
                <p class="mt-2 text-[10px] text-muted">Unggah sertifikat, surat keterangan, atau dokumentasi kegiatan untuk diverifikasi Prodi.</p>
            @enderror
        </div>

        @if ($tombolSelesai)
            {{-- Simpan = cek kolom wajib lalu ringkas jadi kartu. Sisa kolom wajib ditampilkan langsung di sebelahnya. --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-garis pt-4">
                <p data-status-lengkap class="text-xs text-muted" aria-live="polite"></p>
                <button type="button" data-selesai-kegiatan class="btn-primary w-auto gap-1.5 px-4 py-2.5">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
                    Simpan kegiatan
                </button>
            </div>
        @endif
    </fieldset>
</div>
