{{-- Peringatan kalau masih ada pengajuan yang menunggu verifikasi (atau error 'pengajuan' dari server) --}}
@if ($menunggu || $errors->has('pengajuan'))
    <div role="alert" class="flex items-start gap-2.5 rounded-xl bg-[#fdf6e7] px-4 py-3 text-sm text-ink">
        <span class="mt-px grid size-5 shrink-0 place-items-center rounded-full bg-[#aa7408] text-xs font-semibold text-white">!</span>
        <p>
            {{ $errors->first('pengajuan') ?: "Pengajuan #{$menunggu->nomor} masih menunggu verifikasi Prodi. Kamu bisa mengirim pengajuan baru setelah hasilnya keluar." }}
        </p>
    </div>
@endif
