<x-layouts.app title="Dashboard Mahasiswa">

    <div class="space-y-6">
        <x-sapaan :nama="$mahasiswa->nama_lengkap" />

        @include('mahasiswa._status-akademik')
        @include('mahasiswa._pengajuan-ditolak', ['ditolak' => $mahasiswa->pengajuanDitolak()])

        @unless ($profil || $pengajuanTerakhir?->status === \App\Enums\StatusPengajuan::Ditolak)
            <div role="status" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-brand/[0.07] px-5 py-4 text-sm text-ink">
                <p>
                    @if (! $pengajuanTerakhir && ! $mahasiswa->akademikTerverifikasi())
                        Kamu belum punya profil talenta. Setelah data akademikmu disetujui Prodi, isi Profil Karier untuk melihat kecocokanmu.
                    @elseif (! $pengajuanTerakhir)
                        Kamu belum punya profil talenta. Isi Profil Karier supaya Prodi bisa memverifikasi datamu.
                    @elseif ($pengajuanTerakhir->masihMenunggu())
                        Pengajuan #{{ $pengajuanTerakhir->nomor_pengajuan }} sedang diverifikasi Prodi. Dashboard akan terisi setelah pengajuan diverifikasi.
                    @else
                        Pengajuan #{{ $pengajuanTerakhir->nomor_pengajuan }} ditolak Prodi. Cek catatannya lalu ajukan ulang.
                    @endif
                </p>
                @if (! $pengajuanTerakhir && ! $mahasiswa->akademikTerverifikasi())
                    {{-- Revisi M3: Profil Karier masih terkunci, jadi tombol diganti keterangan. --}}
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-medium text-muted ring-1 ring-garis">
                        <x-icon name="lock" size="14" /> Profil Karier terbuka setelah data akademik disetujui
                    </span>
                @else
                    <a href="{{ $pengajuanTerakhir ? route('mahasiswa.status-verifikasi.show', $pengajuanTerakhir->nomor_pengajuan) : route('mahasiswa.profil-karier.profil') }}"
                        class="btn-primary w-auto px-4 py-2.5">{{ $pengajuanTerakhir ? 'Lihat status' : 'Isi Profil Karier' }}</a>
                @endif
            </div>
        @endunless

        @include('mahasiswa._ringkasan-talenta')
    </div>
</x-layouts.app>
