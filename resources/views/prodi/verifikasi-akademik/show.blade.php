<x-layouts.app title="Approval Akademik">
    @php($menunggu = $mahasiswa->akademikMenunggu())
    @php($kartuModal = 'm-auto w-[530px] max-w-[calc(100%-2rem)] rounded-[20px] bg-white p-6 shadow-[0_20px_24px_-4px_rgba(16,24,40,0.08),0_8px_8px_-4px_rgba(16,24,40,0.03)] backdrop:bg-[#0f121a]/35 backdrop:backdrop-blur-[2px]')

    <div class="space-y-6">
        <div>
            <a href="{{ $kembali['url'] }}" class="text-sm text-brand hover:underline">← {{ $kembali['label'] }}</a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">{{ $mahasiswa->nama_lengkap }} · Data akademik</h2>
                <x-status-badge :status="$mahasiswa->status_akademik" />
            </div>
            <p class="mt-1 text-sm text-muted">
                {{ $mahasiswa->nim }} · {{ $mahasiswa->kelas ?? '–' }} · Angkatan {{ $mahasiswa->angkatan ?? '–' }}
                · Dikirim {{ $mahasiswa->tanggal_pengajuan_akademik?->locale('id')->translatedFormat('j M Y, H:i') ?? '–' }}
                @if (! $menunggu && $mahasiswa->tanggal_verifikasi_akademik)
                    · {{ $mahasiswa->status_akademik === \App\Enums\StatusPengajuan::Ditolak ? 'Ditolak' : 'Disetujui' }}
                    {{ $mahasiswa->tanggal_verifikasi_akademik->locale('id')->translatedFormat('j M Y') }}
                @endif
            </p>
        </div>

        @error('akademik')
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        @if ($mahasiswa->status_akademik === \App\Enums\StatusPengajuan::Ditolak && $mahasiswa->catatan_akademik)
            <div class="rounded-xl bg-[#fdecec] px-4 py-3">
                <p class="text-base font-semibold text-[#c62828]">Catatan Prodi</p>
                <p class="mt-1 text-sm text-ink">{{ $mahasiswa->catatan_akademik }}</p>
            </div>
        @endif

        <section class="card">
            @include('mahasiswa._data-akademik', [
                'tabAktif' => $peminatan->first()?->kode_peminatan, 'judulKhs' => 'KHS',
                'khs' => $mahasiswa->khsRegistrasi, 'khsUrl' => route('prodi.verifikasi-akademik.khs', $mahasiswa),
                'ipk' => $mahasiswa->ipk, 'sks' => $mahasiswa->jumlah_sks,
            ])
        </section>

        @if ($menunggu)
            <div class="flex justify-end">
                <div class="grid w-full max-w-[330px] grid-cols-2 gap-4">
                    <button type="button" data-buka-modal="modal-tolak" class="btn-danger">Tolak</button>
                    <button type="button" data-buka-modal="modal-setujui" class="btn-primary p-4">Setujui</button>
                </div>
            </div>

            <dialog id="modal-setujui" data-modal aria-labelledby="modal-setujui-judul" class="{{ $kartuModal }}">
                <form method="POST" action="{{ route('prodi.verifikasi-akademik.setujui', $mahasiswa) }}" class="flex gap-6">
                    @csrf
                    @foreach ($kembali['query'] as $nama => $nilai) <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endforeach
                    <span class="grid size-12 shrink-0 place-items-center rounded-full border-8 border-[#edfaef] bg-[#c7f1cd]">
                        <x-icon name="check-circle" size="24" />
                    </span>
                    <div class="flex-1 space-y-12">
                        <div class="space-y-2">
                            <h3 id="modal-setujui-judul" class="text-xl leading-[1.4] font-semibold text-[#1f1f1f]">Setujui data akademik?</h3>
                            <p class="text-sm leading-[1.2] text-muted">Indeks mata kuliah sudah sesuai dengan KHS. Mahasiswa bisa langsung mengajukan profil karier.</p>
                        </div>
                        <div class="flex justify-end gap-4">
                            <button type="button" data-tutup-modal class="h-[34px] rounded-lg border border-garis px-6 text-sm font-medium text-ink hover:bg-surface">Batalkan</button>
                            <button type="submit" class="h-[34px] rounded-lg bg-brand px-6 text-sm font-medium text-white hover:bg-brand-hover">Setujui</button>
                        </div>
                    </div>
                </form>
            </dialog>

            <dialog id="modal-tolak" data-modal aria-labelledby="modal-tolak-judul" @if ($errors->tolak->any()) data-buka-otomatis @endif class="{{ $kartuModal }}">
                <form method="POST" action="{{ route('prodi.verifikasi-akademik.tolak', $mahasiswa) }}" class="flex gap-6" novalidate>
                    @csrf
                    @foreach ($kembali['query'] as $nama => $nilai) <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}"> @endforeach
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-[#fdecec] text-[30px] leading-none font-semibold text-[#c62828]" aria-hidden="true">!</span>
                    <div class="flex-1 space-y-12">
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <h3 id="modal-tolak-judul" class="text-xl leading-[1.4] font-semibold text-[#1f1f1f]">Tolak data akademik?</h3>
                                <p class="text-sm leading-[1.2] text-muted">Mahasiswa perlu memperbaiki data akademiknya di halaman Profil.</p>
                            </div>
                            <div class="space-y-2">
                                <label for="catatan_akademik" class="text-sm font-semibold text-ink">Catatan Prodi <span class="text-[#c62828]">*</span></label>
                                <textarea id="catatan_akademik" name="catatan_akademik" rows="4" required minlength="10" maxlength="2000"
                                    placeholder="Jelaskan apa yang perlu diperbaiki, mis. indeks PBO tidak sesuai KHS atau KHS tidak terbaca."
                                    class="block w-full resize-y rounded-[10px] border border-garis p-2 text-sm text-ink placeholder:text-muted focus:border-brand focus:ring-2 focus:ring-brand/15 focus:outline-none"
                                    @if ($errors->tolak->has('catatan_akademik')) aria-invalid="true" aria-describedby="catatan-error" @endif>{{ old('catatan_akademik') }}</textarea>
                                @if ($errors->tolak->has('catatan_akademik'))
                                    <p id="catatan-error" class="field-error">{{ $errors->tolak->first('catatan_akademik') }}</p>
                                @else
                                    <p class="field-hint">Catatan ini akan dilihat mahasiswa di dashboard dan halaman Profil.</p>
                                @endif
                            </div>
                        </div>
                        <div class="flex justify-end gap-4">
                            <button type="button" data-tutup-modal class="h-[34px] rounded-lg border border-garis px-6 text-sm font-medium text-ink hover:bg-surface">Batalkan</button>
                            <button type="submit" class="h-[34px] rounded-lg bg-[#c62828] px-6 text-sm font-medium text-white hover:bg-[#a82020]">Tolak</button>
                        </div>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
</x-layouts.app>
