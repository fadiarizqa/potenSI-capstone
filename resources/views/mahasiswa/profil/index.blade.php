<x-layouts.app title="Profil Saya">
    @php($status = $mahasiswa->status_akademik)

    <div class="space-y-6">
        <section class="card flex flex-col gap-6 sm:flex-row sm:items-center">
            <div class="flex items-center gap-4">
                <x-avatar :url="$mahasiswa->fotoUrl()" :inisial="$mahasiswa->initials()" :nama="$mahasiswa->nama_lengkap" class="size-20 text-2xl shadow-card" />
                <div class="min-w-0">
                    <h2 class="truncate text-2xl font-medium tracking-[-0.03em] text-ink">{{ $mahasiswa->nama_lengkap }}</h2>
                    <p class="mt-0.5 text-sm text-muted">{{ $mahasiswa->nim }} · {{ $mahasiswa->kelas ?? '–' }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('mahasiswa.profil.foto.simpan') }}" enctype="multipart/form-data">
                            @csrf
                            <label class="inline-flex items-center gap-1.5 rounded-lg border border-garis px-3 py-1.5 text-xs font-medium text-ink transition hover:border-brand hover:text-brand focus-within:ring-2 focus-within:ring-brand/30">
                                <x-icon name="upload" size="14" />
                                {{ $mahasiswa->foto_profil ? 'Ganti foto' : 'Unggah foto' }}
                                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only" data-kirim-saat-dipilih>
                            </label>
                        </form>
                        @if ($mahasiswa->foto_profil)
                            <form method="POST" action="{{ route('mahasiswa.profil.foto.hapus') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-2 py-1.5 text-xs font-medium text-muted transition hover:bg-red-50 hover:text-[#c62828]">Hapus</button>
                            </form>
                        @endif
                    </div>
                    @error('foto')
                        <p class="field-error">{{ $message }}</p>
                    @else
                        <p class="mt-1 text-[11px] text-muted">JPG, PNG, atau WEBP · maks. 2 MB</p>
                    @enderror
                </div>
            </div>

            <dl class="grid flex-1 grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3 sm:border-l sm:border-garis sm:pl-6">
                <div class="min-w-0">
                    <dt class="text-xs text-muted">Email</dt>
                    <dd class="mt-0.5 truncate font-medium text-ink" title="{{ $mahasiswa->email }}">{{ $mahasiswa->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">No. telepon</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $mahasiswa->no_telepon ?? '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Angkatan</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $mahasiswa->angkatan ?? '–' }}</dd>
                </div>
            </dl>
        </section>

        <section class="card space-y-5" aria-labelledby="judul-akademik">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="judul-akademik" class="text-xl font-medium tracking-[-0.02em] text-ink">Data akademik</h2>
                        <x-status-badge :status="$status" />
                    </div>
                    <p class="mt-1 text-sm text-muted">
                        @if ($status === \App\Enums\StatusPengajuan::Terverifikasi)
                            Disetujui Prodi {{ $mahasiswa->tanggal_verifikasi_akademik?->locale('id')->translatedFormat('j M Y') }}.
                            Data ini otomatis dipakai setiap kamu mengajukan profil karier.
                        @else
                            Prodi memeriksa indeks dan KHS-mu sebelum kamu bisa mengajukan profil karier.
                        @endif
                    </p>
                </div>
                <a href="{{ route('mahasiswa.profil.akademik') }}" class="btn-primary w-auto px-4 py-2.5">
                    {{ $status === \App\Enums\StatusPengajuan::Ditolak ? 'Perbaiki data akademik' : 'Perbarui data akademik' }}
                </a>
            </div>

            @include('mahasiswa._status-akademik', ['tautan' => false])

            <p class="rounded-xl bg-surface px-4 py-3 text-xs text-muted">
                Perbarui data akademik setiap ada indeks baru, misalnya di awal semester. Setiap perubahan dikirim ke Prodi untuk diverifikasi
                ulang, dan selama menunggu kamu belum bisa membuat pengajuan profil karier baru.
            </p>

            @include('mahasiswa._data-akademik', [
                'tabAktif' => $peminatan->first()?->kode_peminatan, 'judulKhs' => 'KHS terbaru', 'khsUrl' => route('mahasiswa.khs'),
                'khs' => $mahasiswa->khsRegistrasi, 'ipk' => $mahasiswa->ipk, 'sks' => $mahasiswa->jumlah_sks,
            ])
        </section>
    </div>
</x-layouts.app>
