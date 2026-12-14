{{-- Hasil kecocokan setiap pengajuan. $riwayat dari DashboardMahasiswa::untuk(), $linkDetail: fn (PengajuanProfil) => url --}}
<section class="card space-y-4">
    <div>
        <h3 class="text-base font-medium text-ink">Hasil kecocokan setiap pengajuan</h3>
        <p class="mt-1 text-sm text-muted">Dashboard hanya menampilkan pengajuan yang terakhir diverifikasi. Buka detail untuk melihat peringkat 15 job role pada pengajuan lain.</p>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-[#eee]">
        <table class="w-full min-w-[760px] text-sm">
            <thead class="bg-surface text-muted">
                <tr class="divide-x divide-[#f5f5f5]">
                    <th scope="col" class="p-2.5 font-medium">Pengajuan</th>
                    <th scope="col" class="p-2.5 font-medium">Status</th>
                    <th scope="col" class="p-2.5 font-medium">Job dituju</th>
                    <th scope="col" class="p-2.5 font-medium">Kecocokan job dituju</th>
                    <th scope="col" class="p-2.5 font-medium">Job teratas</th>
                    <th scope="col" class="w-[90px] p-2.5 font-medium">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f5f5f5] border-t border-[#f5f5f5]">
                @forelse ($riwayat as $r)
                    @php($p = $r['pengajuan'])
                    <tr class="h-[57px] divide-x divide-[#f5f5f5]">
                        <td class="px-3 py-2.5 font-medium text-ink">Pengajuan #{{ $p->nomor_pengajuan }}
                            <span class="block text-xs font-normal text-muted">{{ $p->tanggal_pengajuan->locale('id')->translatedFormat('j M Y') }}</span>
                        </td>
                        <td class="px-3 py-2.5 text-center"><x-status-badge :status="$p->status" /></td>
                        <td class="px-3 py-2.5 text-ink">{{ $p->kode_peminatan }} · {{ $p->jobProfile->nama_job_profile }}</td>
                        <td class="px-3 py-2.5 text-center">
                            @if ($r['dipilih'])
                                <span class="font-medium text-ink">{{ $r['dipilih']['persen'] }}%</span>
                                <span class="ml-1 text-xs text-muted">peringkat #{{ $r['dipilih']['peringkat'] }}</span>
                            @else
                                <span class="text-xs text-muted">{{ $p->status === \App\Enums\StatusPengajuan::Ditolak ? 'Tidak dihitung' : 'Setelah diverifikasi' }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-ink">
                            @if ($r['teratas'])
                                {{ $r['teratas']['nama'] }} <span class="ml-1 text-xs text-muted">{{ $r['teratas']['persen'] }}%</span>
                            @else
                                <span class="text-xs text-muted">–</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <a href="{{ $linkDetail($p) }}" aria-label="Lihat detail Pengajuan #{{ $p->nomor_pengajuan }}" class="inline-flex rounded-full p-1 hover:bg-brand/5">
                                <x-icon name="eye-blue" size="24" />
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-10 text-center text-muted">Belum ada pengajuan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
