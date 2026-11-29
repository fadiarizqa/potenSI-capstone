{{-- Dashboard Mahasiswa (Figma: "Dashboard Mahasiswa"). Data dari App\Support\DashboardMahasiswa. --}}
<x-layouts.app title="Dashboard Mahasiswa">

    <div class="space-y-6">
        @unless ($profil)
            <div role="status" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-brand/[0.07] px-5 py-4 text-sm text-ink">
                <p>
                    @if (! $pengajuanTerakhir)
                        Kamu belum punya profil talenta. Isi Profil Karier supaya Prodi bisa memverifikasi datamu.
                    @elseif ($pengajuanTerakhir->masihMenunggu())
                        Pengajuan #{{ $pengajuanTerakhir->nomor_pengajuan }} sedang diverifikasi Prodi. Dashboard akan terisi setelah pengajuan diverifikasi.
                    @else
                        Pengajuan #{{ $pengajuanTerakhir->nomor_pengajuan }} ditolak Prodi. Cek catatannya lalu ajukan ulang.
                    @endif
                </p>
                <a href="{{ $pengajuanTerakhir ? route('mahasiswa.status-verifikasi.show', $pengajuanTerakhir->nomor_pengajuan) : route('mahasiswa.profil-karier.profil') }}"
                    class="btn-primary w-auto px-4 py-2.5">{{ $pengajuanTerakhir ? 'Lihat status' : 'Isi Profil Karier' }}</a>
            </div>
        @endunless

        @include('mahasiswa._ringkasan-talenta')
    </div>
</x-layouts.app>
