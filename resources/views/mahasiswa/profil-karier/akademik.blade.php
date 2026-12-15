<x-layouts.app title="Profil Karier Mahasiswa">
    @php($tabAktif = $peminatan->firstWhere('kode_peminatan', $peminatanTerpilih)?->kode_peminatan ?? $peminatan->first()?->kode_peminatan)

    <div class="space-y-6">
        <x-stepper :steps="['Profil dan Peminatan', 'Akademik', 'Non-Akademik']" :current="2" />

        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Data akademik</h2>
            <p class="mt-1 text-sm text-muted">Indeks dan KHS diambil otomatis dari data akademik yang sudah disetujui Prodi. Semua mata kuliah yang sudah kamu ambil ikut dihitung, termasuk dari peminatan lain yang mendukung kompetensi job profile. Periksa kembali sebelum lanjut.</p>
        </div>

        @include('mahasiswa._status-akademik')

        <div class="card space-y-6">
            <div class="flex items-center gap-2.5 rounded-xl bg-brand/[0.07] px-4 py-3 text-sm text-ink">
                <span class="grid size-5 shrink-0 place-items-center rounded-full bg-brand text-xs font-semibold text-white">i</span>
                <p>Data ini ikut dikirim bersama pengajuan. Indeks berubah atau ada mata kuliah baru?
                    <a href="{{ route('mahasiswa.profil.akademik') }}" class="font-medium text-brand underline">Perbarui di Profil</a>; perubahan perlu disetujui Prodi sebelum bisa diajukan.</p>
            </div>

            @include('mahasiswa._data-akademik', [
                'tabAktif' => $tabAktif, 'judulKhs' => 'KHS terbaru', 'khsUrl' => route('mahasiswa.khs'),
                'ipk' => $mahasiswa->ipk, 'sks' => $mahasiswa->jumlah_sks,
            ])

            <div class="flex justify-end">
                <div class="grid w-full max-w-[330px] grid-cols-2 gap-4">
                    <a href="{{ route('mahasiswa.profil-karier.profil') }}" class="btn-secondary">Kembali</a>
                    <a href="{{ route('mahasiswa.profil-karier.non-akademik') }}" class="btn-primary p-4">Selanjutnya</a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
