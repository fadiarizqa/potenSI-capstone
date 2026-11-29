{{-- Badge status pengajuan (Figma: "Badge/Status Verifikasi"). Warna selalu disertai teks. null = "Belum Mengajukan". --}}
@props(['status'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2 py-1 text-xs font-medium tracking-[-0.01em] whitespace-nowrap',
    'bg-[#fff4d6] text-[#aa7408]' => $status === \App\Enums\StatusPengajuan::Menunggu,
    'bg-[#e6f4ec] text-[#1e7f4f]' => $status === \App\Enums\StatusPengajuan::Terverifikasi,
    'bg-[#fdecec] text-[#c62828]' => $status === \App\Enums\StatusPengajuan::Ditolak,
    'bg-[#eef0f5] text-muted' => $status === null,
]) }}>{{ $status?->label() ?? 'Belum Mengajukan' }}</span>
