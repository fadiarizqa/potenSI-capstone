{{-- Status Verifikasi · detail pengajuan (Figma: "Detail data pengajuan - Terverifikasi / Menunggu Verifikasi / Ditolak") --}}
<x-layouts.app title="Status Verifikasi">
    @php($ditolak = $pengajuan->status === \App\Enums\StatusPengajuan::Ditolak)

    <div class="space-y-6">
        <div>
            <a href="{{ route('mahasiswa.status-verifikasi.index') }}" class="text-sm text-brand hover:underline">← Kembali ke Status Verifikasi</a>
            <div class="mt-2 flex items-center gap-2">
                <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Pengajuan #{{ $pengajuan->nomor_pengajuan }}</h2>
                <x-status-badge :status="$pengajuan->status" />
            </div>
        </div>

        @error('resubmit')
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        @if ($ditolak && $pengajuan->catatan_prodi)
            <div role="alert" class="rounded-xl bg-[#fdecec] px-4 py-3">
                <p class="text-base font-semibold text-[#c62828]">Catatan Prodi</p>
                <p class="mt-1 text-sm text-ink">{{ $pengajuan->catatan_prodi }}</p>
            </div>
        @endif

        {{-- Hasil kecocokan pengajuan ini (tercatat sejak diverifikasi, juga untuk pengajuan lama) --}}
        @include('pengajuan._hasil-kecocokan')

        @include('pengajuan._detail', ['dokumenRoute' => 'mahasiswa.dokumen'])

        @if ($ditolak)
            <div class="flex justify-end">
                <a href="{{ route('mahasiswa.status-verifikasi.resubmit', $pengajuan->nomor_pengajuan) }}" class="btn-primary w-auto p-4">Resubmit pengajuan</a>
            </div>
        @endif
    </div>
</x-layouts.app>
