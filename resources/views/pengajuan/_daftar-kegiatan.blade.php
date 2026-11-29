{{--
    Daftar kegiatan non-akademik ($bagian = 'daftar') atau modal detail tiap kegiatan ($bagian = 'modal').
    Modal di-include terpisah, di luar <details>, supaya tetap bisa dibuka walau bagian itu ditutup.
    Variabel: $daftarKegiatan (KegiatanNonAkademik dengan kategori.rubrik, kompetensi, dokumen), $dokumenRoute, $bagian
--}}
@php($daftarKegiatan = $daftarKegiatan->values())

@if ($bagian === 'daftar')
    <ul class="mt-4 space-y-3">
        @forelse ($daftarKegiatan as $k)
            <li class="flex items-center gap-3 rounded-xl border border-[#eee] px-4 py-3.5">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand">{{ $loop->iteration }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-ink">{{ $k->nama_kegiatan }}</p>
                    <p class="truncate text-xs text-muted">{{ $k->kategori->nama_kategori }} · {{ $k->penyelenggara ?? '–' }} · {{ $k->periode() }}</p>
                </div>
                <button type="button" data-buka-modal="modal-kegiatan-{{ $k->id_kegiatan }}" aria-label="Lihat detail {{ $k->nama_kegiatan }}"
                    class="rounded-full p-1 hover:bg-brand/5">
                    <x-icon name="eye-blue" size="24" />
                </button>
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-[#e1e3e6] p-4 text-sm text-muted">Tidak ada kegiatan non-akademik di pengajuan ini.</li>
        @endforelse
    </ul>
@else
    @foreach ($daftarKegiatan as $i => $k)
        @include('mahasiswa.status-verifikasi._modal-kegiatan', [
            'k' => $k, 'nomor' => $i + 1, 'total' => $daftarKegiatan->count(), 'dokumenRoute' => $dokumenRoute,
            'idSebelum' => $i > 0 ? 'modal-kegiatan-'.$daftarKegiatan[$i - 1]->id_kegiatan : null,
            'idBerikut' => $i < $daftarKegiatan->count() - 1 ? 'modal-kegiatan-'.$daftarKegiatan[$i + 1]->id_kegiatan : null,
        ])
    @endforeach
@endif
