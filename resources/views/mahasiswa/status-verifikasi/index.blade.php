<x-layouts.app title="Status Verifikasi">
    @php
        $tab = [
            ['label' => 'Semua', 'status' => null, 'jumlah' => $total],
            ['label' => 'Belum diverifikasi', 'status' => \App\Enums\StatusPengajuan::Menunggu, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Menunggu->value]],
            ['label' => 'Terverifikasi', 'status' => \App\Enums\StatusPengajuan::Terverifikasi, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Terverifikasi->value]],
            ['label' => 'Ditolak', 'status' => \App\Enums\StatusPengajuan::Ditolak, 'jumlah' => $jumlahPerStatus[\App\Enums\StatusPengajuan::Ditolak->value]],
        ];
    @endphp

    @if ($pengajuanDitolak)
        <div class="mb-6">@include('mahasiswa._pengajuan-ditolak', ['ditolak' => $pengajuanDitolak])</div>
    @endif

    <section class="card space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <nav aria-label="Filter status" class="flex flex-wrap gap-2">
                @foreach ($tab as $t)
                    @php($aktif = $statusAktif === $t['status'])
                    <a href="{{ route('mahasiswa.status-verifikasi.index', array_filter(['status' => $t['status']?->value, 'q' => $cari])) }}"
                        @if ($aktif) aria-current="page" @endif
                        @class([
                            'inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium whitespace-nowrap transition active:scale-[0.97] focus-visible:ring-2 focus-visible:ring-brand/30 focus-visible:outline-none',
                            'border-brand bg-brand text-white shadow-[0_2px_6px_0_rgba(1,45,254,0.25)]' => $aktif,
                            'border-garis bg-white text-ink shadow-[0_1px_2px_0_rgba(0,0,0,0.06)] hover:border-brand hover:bg-brand/5 hover:text-brand' => ! $aktif,
                        ])>
                        {{ $t['label'] }}
                        <span @class(['min-w-6 rounded-full px-1.5 py-0.5 text-center text-xs font-semibold', 'bg-white/20 text-white' => $aktif, 'bg-surface text-muted' => ! $aktif])>{{ $t['jumlah'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('mahasiswa.status-verifikasi.index') }}" role="search" class="w-full sm:w-[280px]">
                @if ($statusAktif) <input type="hidden" name="status" value="{{ $statusAktif->value }}"> @endif
                <label for="cari" class="sr-only">Cari pengajuan</label>
                <input id="cari" name="q" type="search" value="{{ $cari }}" placeholder="Cari pengajuan…"
                    class="input-cari">
            </form>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-garis">
            <table class="w-full min-w-[880px] text-sm">
                <thead class="bg-surface text-muted">
                    <tr class="divide-x divide-garis">
                        <th scope="col" class="w-[244px] p-2.5 font-medium">Pengajuan</th>
                        <th scope="col" class="p-2.5 font-medium">Isi data</th>
                        <th scope="col" class="p-2.5 font-medium">Tanggal Pengajuan</th>
                        <th scope="col" class="p-2.5 font-medium">Status</th>
                        <th scope="col" class="p-2.5 font-medium">Kecocokan job dipilih</th>
                        <th scope="col" class="w-[120px] p-2.5 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis border-t border-garis">
                    @forelse ($pengajuan as $p)
                        <tr class="h-[57px] divide-x divide-garis">
                            <td class="px-3 py-2.5">
                                <span class="flex items-center gap-2 font-medium text-ink">
                                    Pengajuan #{{ $p->nomor_pengajuan }}
                                    @if ($p->id_pengajuan === $profilAktifId)
                                        <span class="rounded-full bg-[#eef0f5] px-2 py-0.5 text-xs font-medium text-brand">Profil aktif</span>
                                    @endif
                                </span>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="flex flex-wrap justify-center gap-1.5 text-xs text-ink">
                                    <span class="rounded-full bg-surface px-2.5 py-1">{{ $p->kode_peminatan }} · {{ $p->jobProfile->nama_job_profile }}</span>
                                    <span class="rounded-full bg-surface px-2.5 py-1">{{ $p->jumlah_mk }} MK</span>
                                    <span class="rounded-full bg-surface px-2.5 py-1">{{ $p->kegiatan_count }} kegiatan</span>
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-center text-muted">{{ $p->tanggal_pengajuan->locale('id')->translatedFormat('j M Y') }}</td>
                            <td class="px-3 py-2.5 text-center"><x-status-badge :status="$p->status" /></td>
                            <td class="px-3 py-2.5 text-center">
                                @php($cocok = $p->kecocokanDipilih())
                                @if ($cocok)
                                    <span class="font-medium text-ink">{{ (int) round($cocok->nilai_preferensi * 100) }}%</span>
                                    <span class="ml-1 text-xs text-muted">peringkat #{{ $cocok->peringkat }}</span>
                                    @if ($teratas = $p->profilTalenta?->hasilKecocokan->first())
                                        <span class="mt-0.5 block text-xs text-muted">Teratas: {{ $teratas->jobProfile->nama_job_profile }} {{ (int) round($teratas->nilai_preferensi * 100) }}%</span>
                                    @endif
                                @else
                                    <span class="text-xs text-muted">{{ $p->status === \App\Enums\StatusPengajuan::Ditolak ? 'Tidak dihitung' : 'Setelah diverifikasi' }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="inline-flex items-center gap-1">
                                    <a href="{{ route('mahasiswa.status-verifikasi.show', $p->nomor_pengajuan) }}" aria-label="Lihat detail Pengajuan #{{ $p->nomor_pengajuan }}" title="Lihat detail"
                                        class="inline-flex rounded-full p-1 hover:bg-brand/5">
                                        <x-icon name="eye-blue" size="24" />
                                    </a>
                                    @if ($p->status === \App\Enums\StatusPengajuan::Ditolak)
                                        <a href="{{ route('mahasiswa.status-verifikasi.resubmit', $p->nomor_pengajuan) }}" aria-label="Perbaiki Pengajuan #{{ $p->nomor_pengajuan }}" title="Perbaiki pengajuan"
                                            class="inline-flex rounded-full p-1 hover:bg-brand/5">
                                            <x-icon name="edit" size="24" />
                                        </a>
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-10 text-center text-muted">
                                @if ($total === 0)
                                    Belum ada pengajuan. <a href="{{ route('mahasiswa.profil-karier.profil') }}" class="font-medium text-brand hover:underline">Isi Profil Karier</a> untuk membuat pengajuan pertama.
                                @else
                                    Tidak ada pengajuan yang sesuai dengan filter ini.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="text-xs text-muted">Menampilkan {{ $pengajuan->count() }} dari {{ $total }} pengajuan</p>
    </section>
</x-layouts.app>
