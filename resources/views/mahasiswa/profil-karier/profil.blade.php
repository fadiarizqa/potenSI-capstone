<x-layouts.app title="Profil Karier Mahasiswa">
    <div class="space-y-6">
        @unless ($mahasiswa->akademikTerverifikasi())
            {{-- Revisi M3: tampilkan panel terkunci yang jelas, bukan form yang dinonaktifkan. --}}
            <div>
                <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Profil Karier</h2>
                <p class="mt-1 text-sm text-muted">Ajukan tes kecocokan job profile berdasarkan data akademik dan kegiatanmu.</p>
            </div>
            @include('mahasiswa.profil-karier._terkunci')
        @else
        <x-stepper :steps="['Profil dan Peminatan', 'Kegiatan Non-Akademik']" :current="1" />

        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Input data profil dan peminatan</h2>
            <p class="mt-1 text-sm text-muted">Data akan diverifikasi Prodi sebelum dihitung ke profil talenta. Kolom bertanda <x-wajib /> wajib diisi.</p>
        </div>

        @include('mahasiswa.profil-karier._menunggu', ['lapisanKunci' => true])

        {{-- Form tetap terlihat (diburamkan) di bawah lapisan kunci selama ada pengajuan yang belum selesai. --}}
        <div class="relative">
        <form method="POST" action="{{ route('mahasiswa.profil-karier.profil.store') }}" novalidate
            @class(['card', 'pointer-events-none select-none blur-[1.5px] opacity-80' => $menunggu])
            @if ($menunggu) inert aria-hidden="true" @endif>
            @csrf
            <fieldset class="space-y-5" @disabled($menunggu)>

            <div>
                <label for="nim" class="field-label">NIM</label>
                <input id="nim" type="text" value="{{ $mahasiswa->nim }}" readonly class="field-input">
            </div>

            <div>
                <label for="nama" class="field-label">Nama Lengkap</label>
                <input id="nama" type="text" value="{{ $mahasiswa->nama_lengkap }}" readonly class="field-input">
            </div>

            @php
                $peminatanTerpilih = old('kode_peminatan', $draft['kode_peminatan'] ?? null);
                $jobTerpilih = old('id_job_profile', $draft['id_job_profile'] ?? null);
                $jobOptions = $jobPerPeminatan[$peminatanTerpilih] ?? collect();
            @endphp

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="kode_peminatan" class="field-label">Pilihan Peminatan <x-wajib /></label>
                    <select id="kode_peminatan" name="kode_peminatan" required class="field-input"
                        @error('kode_peminatan') aria-invalid="true" aria-describedby="peminatan-error" @enderror>
                        <option value="" disabled @selected(! $peminatanTerpilih)>Pilih peminatan</option>
                        @foreach ($peminatan as $p)
                            <option value="{{ $p->kode_peminatan }}" @selected($peminatanTerpilih === $p->kode_peminatan)>{{ $p->kode_peminatan }} · {{ $p->nama_peminatan }}</option>
                        @endforeach
                    </select>
                    @error('kode_peminatan') <p id="peminatan-error" class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="id_job_profile" class="field-label">Gambaran Job Profile yang Dituju <x-wajib /></label>
                    <select id="id_job_profile" name="id_job_profile" required class="field-input"
                        data-opsi-per-induk='@json($jobPerPeminatan)' data-induk="kode_peminatan"
                        data-placeholder-kosong="Pilih peminatan dulu" data-placeholder="Pilih job profile"
                        @disabled($jobOptions->isEmpty())
                        @error('id_job_profile') aria-invalid="true" aria-describedby="job-error" @enderror>
                        <option value="" disabled @selected(! $jobOptions->contains('id', (int) $jobTerpilih))>
                            {{ $jobOptions->isEmpty() ? 'Pilih peminatan dulu' : 'Pilih job profile' }}
                        </option>
                        @foreach ($jobOptions as $job)
                            <option value="{{ $job['id'] }}" @selected($jobTerpilih == $job['id'])>{{ $job['nama'] }}</option>
                        @endforeach
                    </select>
                    @error('id_job_profile')
                        <p id="job-error" class="field-error">{{ $message }}</p>
                    @else
                        <p class="field-hint">Pilihan job profile menyesuaikan peminatan yang kamu pilih.</p>
                    @enderror
                </div>
            </div>

            {{-- Revisi M5: data akademik hanya ditampilkan (read-only), jadi cukup ringkasan yang bisa dibuka. --}}
            @php($jumlahMk = $nilai->where('sudah_diambil', true)->count())
            <details class="group rounded-2xl border border-garis">
                <summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-6 gap-y-3 px-5 py-4 [&::-webkit-details-marker]:hidden">
                    <span class="min-w-0 flex-1 basis-[220px]">
                        <span class="block text-sm font-medium text-ink">Data akademik yang ikut dikirim</span>
                        <span class="block text-xs text-muted">Diambil otomatis dari data akademik yang disetujui Prodi.</span>
                    </span>
                    <dl class="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                        <div><dt class="text-xs text-muted">IPK</dt><dd class="font-semibold text-ink">{{ $mahasiswa->ipk !== null ? number_format((float) $mahasiswa->ipk, 2, ',', '.') : '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">SKS</dt><dd class="font-semibold text-ink">{{ $mahasiswa->jumlah_sks ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Mata kuliah</dt><dd class="font-semibold text-ink">{{ $jumlahMk }} diisi</dd></div>
                        <div><dt class="text-xs text-muted">KHS</dt><dd class="font-semibold text-ink">{{ $khs ? 'Terlampir' : 'Belum ada' }}</dd></div>
                    </dl>
                    <span class="flex items-center gap-1 text-sm font-medium text-brand">
                        <span class="group-open:hidden">Lihat detail</span><span class="hidden group-open:inline">Tutup</span>
                        <x-icon name="arrow-down-brand" size="16" class="transition group-open:rotate-180" />
                    </span>
                </summary>
                <div class="space-y-4 border-t border-garis p-5">
                    <p class="text-xs text-muted">Indeks berubah atau ada mata kuliah baru?
                        <a href="{{ route('mahasiswa.profil.akademik') }}" class="font-medium text-brand underline">Perbarui di Profil Saya</a>; perubahan perlu disetujui Prodi sebelum bisa diajukan.</p>
                    @include('mahasiswa._data-akademik', [
                        'tabAktif' => $peminatanTerpilih ?: $peminatan->first()?->kode_peminatan, 'judulKhs' => 'KHS terbaru', 'khsUrl' => route('mahasiswa.khs'),
                    ])
                </div>
            </details>

            <div class="flex justify-end pt-6">
                <button type="submit" class="btn-primary w-auto p-4">Selanjutnya</button>
            </div>
            </fieldset>
        </form>

        @if ($menunggu)
            @php($ditolakLapisan = ! $menunggu->masihMenunggu())
            <div class="absolute inset-0 z-10 flex items-start justify-center rounded-3xl bg-white/20 px-4 pt-16 sm:items-center sm:pt-0">
                <section role="status" aria-labelledby="judul-lapisan-kunci"
                    class="flex w-full max-w-md flex-col items-center rounded-3xl border border-garis bg-white px-6 py-8 text-center shadow-[0_12px_40px_rgba(13,44,90,0.12)]">
                    <span @class([
                        'grid size-14 place-items-center rounded-full',
                        'bg-[#fdecec] text-[#c62828]' => $ditolakLapisan,
                        'bg-[#fdf6e7] text-[#aa7408]' => ! $ditolakLapisan,
                    ]) aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 10V8c0-3.31 1-6 6-6s6 2.69 6 6v2" />
                            <path d="M17 22H7c-4 0-5-1-5-5v-2c0-4 1-5 5-5h10c4 0 5 1 5 5v2c0 4-1 5-5 5Z" />
                            <path d="M12 18.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
                        </svg>
                    </span>
                    @if ($ditolakLapisan)
                        <h3 id="judul-lapisan-kunci" class="mt-4 text-lg font-medium text-ink">Pengajuan #{{ $menunggu->nomor_pengajuan }} perlu diperbaiki</h3>
                        <p class="mt-1.5 text-sm text-muted">Form ini dikunci karena pengajuanmu ditolak. Perbaiki pengajuan yang sama, jangan buat baru.</p>
                        <a href="{{ route('mahasiswa.status-verifikasi.resubmit', $menunggu->nomor_pengajuan) }}" class="btn-primary mt-5 w-auto px-5 py-3">Perbaiki pengajuan</a>
                    @else
                        <h3 id="judul-lapisan-kunci" class="mt-4 text-lg font-medium text-ink">Pengajuan #{{ $menunggu->nomor_pengajuan }} sedang diverifikasi Prodi</h3>
                        <p class="mt-1.5 text-sm text-muted">Tunggu Prodi memverifikasi data pengajuanmu, setelah itu kamu dapat melakukan pengajuan baru.</p>
                        <a href="{{ route('mahasiswa.status-verifikasi.show', $menunggu->nomor_pengajuan) }}" class="btn-secondary mt-5 w-auto px-5 py-3">Lihat status pengajuan</a>
                    @endif
                </section>
            </div>
        @endif
        </div>
        @endunless
    </div>
</x-layouts.app>
