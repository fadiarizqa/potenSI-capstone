{{-- Profil Karier · Langkah 2 (Figma: "Dashboard Mahasiswa - 2 · Opsi A (Tabel)") --}}
<x-layouts.app title="Profil Karier Mahasiswa">
    @php($tabAktif = $peminatan->firstWhere('kode_peminatan', $peminatanTerpilih)?->kode_peminatan ?? $peminatan->first()?->kode_peminatan)

    <div class="space-y-6">
        <x-stepper :steps="['Profil dan Peminatan', 'Akademik', 'Non-Akademik']" :current="2" />

        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Data akademik</h2>
            <p class="mt-1 text-sm text-muted">Nilai dan KHS diambil otomatis dari data registrasimu. Periksa kembali sebelum lanjut.</p>
        </div>

        <div class="card space-y-6">
            <div class="flex items-center gap-2.5 rounded-xl bg-brand/[0.07] px-4 py-3 text-sm text-ink">
                <span class="grid size-5 shrink-0 place-items-center rounded-full bg-brand text-xs font-semibold text-white">i</span>
                Data ini ikut dikirim bersama pengajuan dan diverifikasi Prodi. Kalau pengajuan ditolak, kamu bisa memperbaikinya saat resubmit.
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
