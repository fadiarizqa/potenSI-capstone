{{--
    Unggah KHS. Revisi M2: KHS hanya bukti untuk Prodi (bukan pengisi nilai otomatis), aktif setelah ada indeks yang diisi.
    Mahasiswa baru yang belum mengisi indeks boleh tidak mengunggah KHS.
--}}
@php($khsLama ??= null)

<div data-khs @if (! $khsLama) data-khs-kunci @endif>
    <label for="khs" class="field-label">{{ $khsLama ? 'KHS' : 'Unggah KHS' }}
        @unless ($khsLama)
            <span data-khs-wajib class="hidden"><x-wajib /></span>
        @endunless
    </label>
    @if ($khsLama)
        {{-- KHS yang sudah dikirim tetap dipakai, kecuali mahasiswa memilih "Ganti file". --}}
        <div data-khs-lama @class(['flex items-center gap-3 rounded-xl border border-garis p-3', 'hidden' => $errors->has('khs')])>
            <x-icon name="file-pdf" size="40" />
            <div class="min-w-0 flex-1 text-xs">
                <p class="flex items-center gap-2 font-semibold text-ink">
                    <span class="truncate">{{ $khsLama->nama_file }}</span>
                    <span class="shrink-0 rounded-full bg-[#e8f5ec] px-2 py-0.5 text-[11px] font-medium text-[#1b7a3d]">Dipakai</span>
                </p>
                <p class="mt-1 text-muted">Diunggah {{ $khsLama->tanggal_unggah?->locale('id')->translatedFormat('j M Y') }} · {{ $khsLama->ukuranLabel() }} · tetap dipakai</p>
            </div>
            <a href="{{ route('mahasiswa.khs') }}" target="_blank" rel="noopener" aria-label="Pratinjau KHS saat ini" title="Pratinjau"
                data-pratinjau data-pratinjau-url="{{ route('mahasiswa.khs') }}" data-pratinjau-nama="{{ $khsLama->nama_file }}" class="rounded-full p-1 hover:bg-brand/5">
                <x-icon name="eye-blue" size="24" />
            </a>
            <button type="button" data-ganti-khs class="shrink-0 rounded-full border border-brand px-3.5 py-1.5 text-xs font-medium text-brand transition hover:bg-brand/5">Ganti file</button>
        </div>
    @endif
    {{-- Revisi M7: mode ganti KHS dibuat jelas: apa yang terjadi pada KHS lama + tombol batal yang terlihat. --}}
    <div data-khs-baru @class(['hidden' => $khsLama && ! $errors->has('khs'), 'space-y-3 rounded-xl border border-brand/40 bg-[#f7f8ff] p-4' => $khsLama])>
        @if ($khsLama)
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1 basis-[260px] text-sm">
                    <p class="font-medium text-ink">Ganti dengan KHS baru</p>
                    <p class="mt-0.5 text-xs text-muted">
                        Pilih file KHS terbaru di bawah. Setelah kamu klik kirim, KHS baru menggantikan
                        <span class="font-medium text-ink">{{ $khsLama->nama_file }}</span>. Belum jadi ganti? Batalkan, KHS lama tetap dipakai.
                    </p>
                </div>
                <button type="button" data-batal-ganti-khs class="btn-netral w-auto shrink-0 px-4 py-2 text-sm">Batal, tetap pakai KHS lama</button>
            </div>
        @endif
        <label data-dropzone
            @class([
                'flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed bg-white px-4 py-3 text-center text-xs text-[#666] transition hover:border-brand data-[drag]:border-brand data-[drag]:bg-brand/5',
                'has-disabled:cursor-not-allowed has-disabled:bg-surface has-disabled:opacity-60 has-disabled:hover:border-[#999]',
                'border-red-500' => $errors->has('khs'),
                'border-[#999]' => ! $errors->has('khs'),
            ])>
            <x-icon name="upload" size="24" />
            <span data-dropzone-label>Seret dan lepas file di sini atau <span class="text-brand underline">pilih file</span></span>
            <span class="text-[#5a5a5a]">{{ \App\Models\Dokumen::labelAturan() }}</span>
            <input id="khs" name="khs" type="file" accept="{{ \App\Models\Dokumen::acceptAttr() }}" class="sr-only"
                aria-describedby="khs-hint @error('khs') khs-error @enderror" @error('khs') aria-invalid="true" @enderror>
        </label>
        {{-- Revisi M6: cek file yang dipilih sebelum dikirim. --}}
        <button type="button" data-pratinjau data-pratinjau-input="khs"
            class="mt-2 hidden items-center gap-1.5 text-sm font-medium text-brand hover:underline">
            <x-icon name="eye-blue" size="18" /> Pratinjau file yang dipilih
        </button>
    </div>
    @error('khs')
        <p id="khs-error" class="field-error">{{ $message }}</p>
    @enderror
    <div id="khs-hint" class="mt-2 space-y-1 text-xs text-muted">
        @if ($khsLama)
            <p>Ganti file hanya kalau ada KHS terbaru (misalnya setelah semester baru).</p>
        @else
            <p data-khs-pesan-kunci class="hidden font-medium text-ink">Belum ada indeks yang kamu isi, jadi KHS belum perlu diunggah. Mahasiswa baru yang belum punya nilai boleh langsung lanjut.</p>
            <p data-khs-pesan-buka>Wajib diunggah karena kamu sudah mengisi indeks mata kuliah.</p>
        @endif
        <p>KHS akan digunakan Prodi untuk memverifikasi nilai yang kamu isi. Nilai <span class="font-medium text-ink">tidak</span> terisi otomatis dari KHS.</p>
    </div>
</div>
