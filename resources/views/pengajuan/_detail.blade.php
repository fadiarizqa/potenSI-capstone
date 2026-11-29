{{--
    Isi detail pengajuan: Profil & peminatan, Data akademik, Data non-akademik + modal detail tiap kegiatan.
    Dipakai mahasiswa (Status Verifikasi) dan Prodi (Approval).
    Variabel: $pengajuan, $user, $peminatan, $nilai, $dataAkademik, $namaSkill,
              $buktiRoute (nama route file bukti, mis. 'mahasiswa.kegiatan.bukti'), $khsUrl
--}}
    <div class="card space-y-4">
        {{-- Profil & peminatan --}}
        <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
            <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                Profil &amp; peminatan
                <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
            </summary>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                @foreach ([
                    'NIM' => $user->nim,
                    'Nama lengkap' => $user->name,
                    'Peminatan' => $pengajuan->peminatan->kode.' · '.$pengajuan->peminatan->nama,
                    'Job profile yang dituju' => $pengajuan->jobProfile->nama,
                ] as $label => $isi)
                    <div>
                        <dt class="text-xs text-muted">{{ $label }}</dt>
                        <dd class="mt-1 text-sm font-medium text-ink">{{ $isi }}</dd>
                    </div>
                @endforeach
            </dl>
        </details>

        {{-- Data akademik --}}
        <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
            <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                Data akademik
                <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
            </summary>
            <div class="mt-4">
                @include('mahasiswa._data-akademik', ['tabAktif' => $pengajuan->peminatan->kode, 'khsUrl' => $khsUrl])
            </div>
        </details>

        {{-- Data non-akademik --}}
        <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
            <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                Data non-akademik
                <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
            </summary>
            <ul class="mt-4 space-y-3">
                @forelse ($pengajuan->kegiatan as $k)
                    <li class="flex items-center gap-3 rounded-xl border border-[#eee] px-4 py-3.5">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#f2f4ff] text-sm font-semibold text-brand">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-ink">{{ $k->nama }}</p>
                            <p class="truncate text-xs text-muted">{{ $k->kategori->label() }} · {{ $k->penyelenggara }} · {{ $k->periode() }}</p>
                        </div>
                        <button type="button" data-buka-modal="modal-kegiatan-{{ $k->id }}" aria-label="Lihat detail {{ $k->nama }}"
                            class="rounded-full p-1 hover:bg-brand/5">
                            <x-icon name="eye-blue" size="24" />
                        </button>
                    </li>
                @empty
                    <li class="rounded-xl border border-dashed border-[#e1e3e6] p-4 text-sm text-muted">Tidak ada kegiatan non-akademik di pengajuan ini.</li>
                @endforelse
            </ul>
        </details>
    </div>

    {{-- Modal detail tiap kegiatan --}}
    @php($daftarKegiatan = $pengajuan->kegiatan->values())
    @foreach ($daftarKegiatan as $i => $k)
        @include('mahasiswa.status-verifikasi._modal-kegiatan', [
            'k' => $k, 'nomor' => $i + 1, 'total' => $daftarKegiatan->count(), 'namaSkill' => $namaSkill, 'buktiRoute' => $buktiRoute,
            'idSebelum' => $i > 0 ? 'modal-kegiatan-'.$daftarKegiatan[$i - 1]->id : null,
            'idBerikut' => $i < $daftarKegiatan->count() - 1 ? 'modal-kegiatan-'.$daftarKegiatan[$i + 1]->id : null,
        ])
    @endforeach

