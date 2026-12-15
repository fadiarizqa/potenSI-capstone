@php($daftarKegiatan = $daftarKegiatan->values())
@php($formPersetujuan ??= null)

@if ($bagian === 'daftar')
    <ul class="mt-4 space-y-3">
        @forelse ($daftarKegiatan as $k)
            <li class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-xl border border-[#eee] px-4 py-3.5">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand">{{ $loop->iteration }}</span>
                <div class="min-w-[9rem] flex-1">
                    <p class="line-clamp-2 text-sm font-medium text-ink">{{ $k->nama_kegiatan }}</p>
                    <p class="line-clamp-2 text-xs text-muted">{{ $k->kategori->nama_kategori }} · {{ $k->penyelenggara ?? '–' }} · {{ $k->periode() }}</p>
                </div>
                <div class="ml-auto flex shrink-0 items-center gap-2">
                @if ($formPersetujuan)
                    <label class="flex shrink-0 items-center gap-2 text-xs font-medium text-ink">
                        <input type="checkbox" form="{{ $formPersetujuan }}" name="persetujuan[{{ $k->id_kegiatan }}][disetujui]" value="1" checked
                            class="size-4 accent-brand">
                        Disetujui
                    </label>
                @elseif ($k->ditolak())
                    <span class="shrink-0 rounded-full bg-[#fdecea] px-2.5 py-1 text-xs font-medium text-[#c62828]">Tidak dihitung</span>
                @elseif ($k->dihitung() && $k->relevan === false)
                    <span class="shrink-0 rounded-full bg-[#fff4e5] px-2.5 py-1 text-xs font-medium text-[#b26a00]">Tidak relevan</span>
                @endif
                <button type="button" data-buka-modal="modal-kegiatan-{{ $k->id_kegiatan }}" aria-label="Lihat detail {{ $k->nama_kegiatan }}"
                    class="rounded-full p-1 hover:bg-brand/5">
                    <x-icon name="eye-blue" size="24" />
                </button>
                </div>
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-[#e1e3e6] p-4 text-sm text-muted">Tidak ada kegiatan non-akademik di pengajuan ini.</li>
        @endforelse
    </ul>
@else
    @foreach ($daftarKegiatan as $i => $k)
        @include('mahasiswa.status-verifikasi._modal-kegiatan', [
            'k' => $k, 'nomor' => $i + 1, 'total' => $daftarKegiatan->count(), 'dokumenRoute' => $dokumenRoute, 'formPersetujuan' => $formPersetujuan,
            'idSebelum' => $i > 0 ? 'modal-kegiatan-'.$daftarKegiatan[$i - 1]->id_kegiatan : null,
            'idBerikut' => $i < $daftarKegiatan->count() - 1 ? 'modal-kegiatan-'.$daftarKegiatan[$i + 1]->id_kegiatan : null,
        ])
    @endforeach
@endif
