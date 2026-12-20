@include('mahasiswa._status-akademik')

@if ($menunggu && ! $menunggu->masihMenunggu())
    @include('mahasiswa._pengajuan-ditolak', ['ditolak' => $menunggu])
@elseif (($menunggu && ! ($lapisanKunci ?? false)) || ($errors->has('pengajuan') && $mahasiswa->akademikTerverifikasi()))
    <div role="alert" class="flex items-start gap-2.5 rounded-xl bg-[#fdf6e7] px-4 py-3 text-sm text-ink">
        <span class="mt-px grid size-5 shrink-0 place-items-center rounded-full bg-[#aa7408] text-xs font-semibold text-white">!</span>
        <p>
            {{ $errors->first('pengajuan') ?: ($menunggu->masihMenunggu()
                ? "Pengajuan #{$menunggu->nomor_pengajuan} masih menunggu verifikasi Prodi. Kamu bisa mengirim pengajuan baru setelah hasilnya keluar."
                : "Pengajuan #{$menunggu->nomor_pengajuan} ditolak Prodi. Perbaiki dan ajukan ulang lewat halaman Status Verifikasi.") }}
        </p>
    </div>
@endif
