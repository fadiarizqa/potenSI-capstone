{{--
    Isi detail pengajuan: Profil & peminatan, Data akademik, Data non-akademik + modal detail tiap kegiatan.
    Dipakai mahasiswa (Status Verifikasi) dan Prodi (Approval).
    Variabel: $pengajuan (dengan kegiatan, nilaiMataKuliah, dokumen), $mahasiswa, $peminatan,
              $dokumenRoute (nama route file dokumen, mis. 'mahasiswa.dokumen' / 'prodi.dokumen')
--}}
    @php($khs = $pengajuan->dokumen->firstWhere('jenis_dokumen', \App\Enums\JenisDokumen::Khs))

    <div class="card space-y-4">
        {{-- Profil & peminatan --}}
        <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
            <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                Profil &amp; peminatan
                <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
            </summary>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                @foreach ([
                    'NIM' => $mahasiswa->nim,
                    'Nama lengkap' => $mahasiswa->nama_lengkap,
                    'Peminatan' => $pengajuan->peminatan->kode_peminatan.' · '.$pengajuan->peminatan->nama_peminatan,
                    'Job profile yang dituju' => $pengajuan->jobProfile->nama_job_profile,
                ] as $label => $isi)
                    <div>
                        <dt class="text-xs text-muted">{{ $label }}</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">{{ $isi }}</dd>
                    </div>
                @endforeach
            </dl>
        </details>

        {{-- Data akademik --}}
        <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
            <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                Data akademik
                <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
            </summary>
            <div class="mt-4">
                @include('mahasiswa._data-akademik', [
                    'tabAktif' => $pengajuan->kode_peminatan,
                    'nilai' => $pengajuan->nilaiMataKuliah->keyBy('kode_mk'),
                    'khs' => $khs,
                    'khsUrl' => $khs ? route($dokumenRoute, $khs) : null,
                    'ipk' => $mahasiswa->ipk,
                    'sks' => $mahasiswa->jumlah_sks,
                ])
            </div>
        </details>

        {{-- Data non-akademik --}}
        <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
            <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                Data non-akademik
                <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
            </summary>
            @include('pengajuan._daftar-kegiatan', ['daftarKegiatan' => $pengajuan->kegiatan, 'bagian' => 'daftar'])
        </details>
    </div>

    {{-- Modal detail tiap kegiatan --}}
    @include('pengajuan._daftar-kegiatan', ['daftarKegiatan' => $pengajuan->kegiatan, 'bagian' => 'modal'])
