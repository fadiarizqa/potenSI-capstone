<x-layouts.app title="Approval Kecocokan">
    @php($menunggu = $pengajuan->masihMenunggu())

    <div class="space-y-6">
        <div>
            <a href="{{ $kembali['url'] }}" class="text-sm text-brand hover:underline">← {{ $kembali['label'] }}</a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">{{ $mahasiswa->nama_lengkap }} · Pengajuan #{{ $pengajuan->nomor_pengajuan }}</h2>
                <x-status-badge :status="$pengajuan->status" />
            </div>
            <p class="mt-1 text-sm text-muted">
                Diajukan {{ $pengajuan->tanggal_pengajuan->locale('id')->translatedFormat('j M Y') }}
                @if (! $menunggu && $pengajuan->tanggal_verifikasi)
                    · {{ $pengajuan->status === \App\Enums\StatusPengajuan::Ditolak ? 'Ditolak' : 'Diverifikasi' }}
                    {{ $pengajuan->tanggal_verifikasi->locale('id')->translatedFormat('j M Y') }}
                @endif
            </p>
        </div>

        @error('pengajuan')
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        @if ($pengajuan->status === \App\Enums\StatusPengajuan::Ditolak && $pengajuan->catatan_prodi)
            <div class="rounded-xl bg-[#fdecec] px-4 py-3">
                <p class="text-base font-semibold text-[#c62828]">Catatan Prodi</p>
                <p class="mt-1 text-sm text-ink">{{ $pengajuan->catatan_prodi }}</p>
            </div>
        @endif

        @include('pengajuan._hasil-kecocokan', ['linkProfil' => route('prodi.data-mahasiswa.show', [$mahasiswa, ...\App\Support\AsalHalaman::dariPengajuan($pengajuan)])])

        @include('pengajuan._detail', ['dokumenRoute' => 'prodi.dokumen', 'formPersetujuan' => $menunggu ? 'form-verifikasi' : null])

        @if ($menunggu)
            <div class="flex justify-end">
                <div class="grid w-full max-w-[330px] grid-cols-2 gap-4">
                    <button type="button" data-buka-modal="modal-tolak" class="btn-danger">Tolak</button>
                    <button type="button" data-buka-modal="modal-verifikasi" class="btn-primary p-4">Verifikasi</button>
                </div>
            </div>

            <dialog id="modal-verifikasi" data-modal aria-labelledby="modal-verifikasi-judul"
                class="m-auto w-[530px] max-w-[calc(100%-2rem)] rounded-[20px] bg-white p-6 shadow-[0_20px_24px_-4px_rgba(16,24,40,0.08),0_8px_8px_-4px_rgba(16,24,40,0.03)] backdrop:bg-[#0f121a]/35 backdrop:backdrop-blur-[2px]">
                <form id="form-verifikasi" method="POST" action="{{ route('prodi.approval.verifikasi', $pengajuan) }}" class="flex gap-6">
                    @csrf
                    @foreach ($kembali['query'] as $nama => $nilai) <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endforeach
                    <input type="hidden" name="persetujuan_dikirim" value="1">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full border-8 border-[#edfaef] bg-[#c7f1cd]">
                        <x-icon name="check-circle" size="24" />
                    </span>
                    <div class="flex-1 space-y-12">
                        <div class="space-y-2">
                            <h3 id="modal-verifikasi-judul" class="text-xl leading-[1.4] font-semibold text-[#1f1f1f]">Konfirmasi Verifikasi</h3>
                            <p class="text-sm leading-[1.2] text-muted">Apakah Anda ingin menyetujui pengajuan profil mahasiswa ini?</p>
                            @if ($pengajuan->kegiatan->isNotEmpty())
                                <p class="text-xs leading-[1.4] text-muted">Kegiatan dan skill yang tidak dicentang di bagian Data non-akademik tidak dihitung. Magang tanpa hard skill yang disetujui dinilai “tidak relevan” (skor 2).</p>
                            @endif
                        </div>
                        <div class="flex justify-end gap-4">
                            <button type="button" data-tutup-modal class="h-[34px] rounded-lg border border-garis px-6 text-sm font-medium text-ink hover:bg-surface">Batalkan</button>
                            <button type="submit" class="h-[34px] rounded-lg bg-brand px-6 text-sm font-medium text-white hover:bg-brand-hover">Lanjutkan</button>
                        </div>
                    </div>
                </form>
            </dialog>

            <dialog id="modal-tolak" data-modal aria-labelledby="modal-tolak-judul" @if ($errors->tolak->any()) data-buka-otomatis @endif
                class="m-auto w-[530px] max-w-[calc(100%-2rem)] rounded-[20px] bg-white p-6 shadow-[0_20px_24px_-4px_rgba(16,24,40,0.08),0_8px_8px_-4px_rgba(16,24,40,0.03)] backdrop:bg-[#0f121a]/35 backdrop:backdrop-blur-[2px]">
                <form method="POST" action="{{ route('prodi.approval.tolak', $pengajuan) }}" class="flex gap-6" novalidate>
                    @csrf
                    @foreach ($kembali['query'] as $nama => $nilai) <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endforeach
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-[#fdecec] text-[30px] leading-none font-semibold text-[#c62828]" aria-hidden="true">!</span>
                    <div class="flex-1 space-y-12">
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <h3 id="modal-tolak-judul" class="text-xl leading-[1.4] font-semibold text-[#1f1f1f]">Tolak pengajuan ini?</h3>
                                <p class="text-sm leading-[1.2] text-muted">Apakah Anda ingin menolak pengajuan profil mahasiswa ini?</p>
                            </div>
                            <div class="space-y-2">
                                <label for="catatan_prodi" class="text-sm font-semibold text-ink">Catatan Prodi <span class="text-[#c62828]">*</span></label>
                                <textarea id="catatan_prodi" name="catatan_prodi" rows="4" required minlength="10" maxlength="2000"
                                    placeholder="Jelaskan apa yang perlu diperbaiki mahasiswa, mis. nilai yang tidak sesuai KHS atau bukti yang kurang."
                                    class="block w-full resize-y rounded-[10px] border border-garis p-2 text-sm text-ink placeholder:text-muted focus:border-brand focus:ring-2 focus:ring-brand/15 focus:outline-none"
                                    @if ($errors->tolak->has('catatan_prodi')) aria-invalid="true" aria-describedby="catatan-error" @endif>{{ old('catatan_prodi') }}</textarea>
                                @if ($errors->tolak->has('catatan_prodi'))
                                    <p id="catatan-error" class="field-error">{{ $errors->tolak->first('catatan_prodi') }}</p>
                                @else
                                    <p class="field-hint">Catatan ini akan dilihat mahasiswa di halaman Status Verifikasi.</p>
                                @endif
                            </div>
                        </div>
                        <div class="flex justify-end gap-4">
                            <button type="button" data-tutup-modal class="h-[34px] rounded-lg border border-garis px-6 text-sm font-medium text-ink hover:bg-surface">Batalkan</button>
                            <button type="submit" class="h-[34px] rounded-lg bg-[#c62828] px-6 text-sm font-medium text-white hover:bg-[#a82020]">Lanjutkan</button>
                        </div>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
</x-layouts.app>
