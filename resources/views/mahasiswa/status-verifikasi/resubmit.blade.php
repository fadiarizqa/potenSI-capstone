<x-layouts.app title="Status Verifikasi">
    @php
        $peminatanTerpilih = old('kode_peminatan', $pengajuan->kode_peminatan);
        $jobTerpilih = old('id_job_profile', $pengajuan->id_job_profile);
        $jobOptions = $jobPerPeminatan[$peminatanTerpilih] ?? collect();
        $partial = compact('kategori', 'rubrikPerKategori', 'hardSkill', 'softSkill', 'maksPendukung') + ['tombolSelesai' => true];
    @endphp

    <div class="space-y-6">
        <div>
            <a href="{{ route('mahasiswa.status-verifikasi.show', $pengajuan->nomor_pengajuan) }}" class="text-sm text-brand hover:underline">← Kembali ke detail pengajuan</a>
            <h2 class="mt-2 text-[28px] font-medium tracking-[-0.04em] text-ink">Perbaiki Pengajuan #{{ $pengajuan->nomor_pengajuan }}</h2>
            <p class="mt-1 text-sm text-muted">Sesuaikan isian dengan catatan Prodi, lalu kirim ulang. Pengajuan akan diverifikasi lagi oleh Prodi.</p>
        </div>

        @if ($pengajuan->catatan_prodi)
            <div class="rounded-xl bg-[#fdecec] px-4 py-3">
                <p class="text-base font-semibold text-[#c62828]">Catatan Prodi</p>
                <p class="mt-1 text-sm text-ink">{{ $pengajuan->catatan_prodi }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                Ada data yang perlu diperbaiki (ditandai merah). File bukti <strong>baru</strong> perlu dipilih ulang; file lama tetap tersimpan.
                @error('pengajuan') <p class="mt-1">{{ $message }}</p> @enderror
            </div>
        @endif

        <form method="POST" action="{{ route('mahasiswa.status-verifikasi.resubmit.simpan', $pengajuan->nomor_pengajuan) }}" enctype="multipart/form-data"
            novalidate data-form-kegiatan data-semua-tertutup data-rubrik='@json($rubrikPerKategori)' class="space-y-6">
            @csrf

            <div class="card space-y-4">
                <details open class="group rounded-3xl border border-garis p-6 shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                        Profil &amp; peminatan <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
                    </summary>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div><label for="nim" class="field-label">NIM</label><input id="nim" type="text" value="{{ $mahasiswa->nim }}" readonly class="field-input"></div>
                        <div><label for="nama" class="field-label">Nama lengkap</label><input id="nama" type="text" value="{{ $mahasiswa->nama_lengkap }}" readonly class="field-input"></div>
                        <div>
                            <label for="kode_peminatan" class="field-label">Peminatan <x-wajib /></label>
                            <select id="kode_peminatan" name="kode_peminatan" class="field-input" @error('kode_peminatan') aria-invalid="true" @enderror>
                                @foreach ($peminatan as $p)
                                    <option value="{{ $p->kode_peminatan }}" @selected($peminatanTerpilih === $p->kode_peminatan)>{{ $p->kode_peminatan }} · {{ $p->nama_peminatan }}</option>
                                @endforeach
                            </select>
                            @error('kode_peminatan') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="id_job_profile" class="field-label">Job profile yang dituju <x-wajib /></label>
                            <select id="id_job_profile" name="id_job_profile" class="field-input"
                                data-opsi-per-induk='@json($jobPerPeminatan)' data-induk="kode_peminatan"
                                data-placeholder-kosong="Pilih peminatan dulu" data-placeholder="Pilih job profile"
                                @error('id_job_profile') aria-invalid="true" @enderror>
                                @foreach ($jobOptions as $job)
                                    <option value="{{ $job['id'] }}" @selected($jobTerpilih == $job['id'])>{{ $job['nama'] }}</option>
                                @endforeach
                            </select>
                            @error('id_job_profile') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </details>

                <details open class="group rounded-3xl border border-garis p-6 shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                        Data akademik <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
                    </summary>
                    <div class="mt-4">
                        {{-- Catatan persiapan UAT no. 3: resubmit hanya menampilkan data akademik; perubahan lewat halaman Profil. --}}
                        <div class="mb-4 space-y-3">
                            @include('mahasiswa._status-akademik')
                            <p class="rounded-xl bg-surface px-4 py-3 text-sm text-muted">
                                Data akademik tidak diubah di sini. Kalau indeks atau KHS perlu diperbaiki,
                                <a href="{{ route('mahasiswa.profil.akademik') }}" class="font-medium text-brand underline">perbarui di Profil</a>,
                                tunggu persetujuan Prodi, lalu kembali ke sini untuk resubmit.
                            </p>
                        </div>
                        @include('mahasiswa._data-akademik', [
                            'tabAktif' => $peminatanTerpilih, 'judulKhs' => 'KHS terbaru', 'khsUrl' => route('mahasiswa.khs'),
                            'ipk' => $mahasiswa->ipk, 'sks' => $mahasiswa->jumlah_sks,
                        ])
                    </div>
                </details>

                <details open class="group rounded-3xl border border-garis p-6 shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                        Data non-akademik <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
                    </summary>
                    <div class="mt-4 space-y-4">
                        <div data-daftar-kegiatan class="space-y-4">
                            @foreach ($blok as $key => $data)
                                @include('mahasiswa.profil-karier._kegiatan', ['key' => $key, 'data' => $data, 'buktiLama' => isset($data['id']) ? ($buktiLama[$data['id']] ?? null) : null] + $partial)
                            @endforeach
                        </div>
                        <p data-kegiatan-kosong class="hidden rounded-xl border border-dashed border-garis p-4 text-center text-sm text-muted">Belum ada kegiatan.</p>
                        <button type="button" data-tambah-kegiatan
                            class="flex h-12 w-full items-center justify-center rounded-xl border-[1.5px] border-dashed border-brand bg-[#f2f4ff] text-sm font-medium text-brand transition hover:bg-brand/10">
                            +&nbsp;&nbsp;Tambah kegiatan lain
                        </button>
                    </div>
                </details>
            </div>

            <div class="flex justify-end">
                <div class="grid w-full max-w-[330px] grid-cols-2 gap-4">
                    <a href="{{ route('mahasiswa.status-verifikasi.show', $pengajuan->nomor_pengajuan) }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary p-4" @disabled(! $mahasiswa->akademikTerverifikasi())>Kirim ulang</button>
                </div>
            </div>
            @unless ($mahasiswa->akademikTerverifikasi())
                <p class="text-right text-xs text-muted">Tombol Kirim ulang aktif setelah data akademikmu disetujui Prodi.</p>
            @endunless

            <template data-template-kegiatan>
                @include('mahasiswa.profil-karier._kegiatan', ['key' => '__KEY__', 'data' => [], 'buktiLama' => null] + $partial)
            </template>
        </form>
    </div>
</x-layouts.app>
