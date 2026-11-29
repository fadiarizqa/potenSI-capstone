{{-- Resubmit pengajuan yang ditolak (Figma: "Resubmit Pengajuan", "- Edited") --}}
<x-layouts.app title="Status Verifikasi">
    @php
        $peminatanTerpilih = old('peminatan_id', $pengajuan->peminatan_id);
        $jobTerpilih = old('job_profile_id', $pengajuan->job_profile_id);
        $jobOptions = $jobPerPeminatan[$peminatanTerpilih] ?? collect();
        $partial = compact('kategori', 'hardSkill', 'softSkill', 'maksPendukung') + ['tombolSelesai' => true];
        $kodeAktif = $peminatan->firstWhere('id', $peminatanTerpilih)?->kode ?? $peminatan->first()->kode;
    @endphp

    <div class="space-y-6">
        <div>
            <a href="{{ route('mahasiswa.status-verifikasi.show', $pengajuan->nomor) }}" class="text-sm text-brand hover:underline">← Kembali ke detail pengajuan</a>
            <h2 class="mt-2 text-[28px] font-medium tracking-[-0.04em] text-ink">Resubmit Pengajuan #{{ $pengajuan->nomor }}</h2>
        </div>

        @if ($pengajuan->catatan_prodi)
            <div class="rounded-xl bg-[#fdecec] px-4 py-3">
                <p class="text-base font-semibold text-[#c62828]">Catatan Prodi</p>
                <p class="mt-1 text-sm text-ink">{{ $pengajuan->catatan_prodi }}</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                Ada data yang perlu diperbaiki (ditandai merah). File bukti <strong>baru</strong> perlu dipilih ulang; file lama tetap tersimpan.
            </div>
        @endif

        <form method="POST" action="{{ route('mahasiswa.status-verifikasi.resubmit.simpan', $pengajuan->nomor) }}" enctype="multipart/form-data"
            novalidate data-form-kegiatan data-semua-tertutup class="space-y-6">
            @csrf

            <div class="card space-y-4">
                {{-- Profil & peminatan (bisa diubah) --}}
                <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                        Profil &amp; peminatan <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
                    </summary>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div><label for="nim" class="field-label">NIM</label><input id="nim" type="text" value="{{ $user->nim }}" readonly class="field-input"></div>
                        <div><label for="nama" class="field-label">Nama lengkap</label><input id="nama" type="text" value="{{ $user->name }}" readonly class="field-input"></div>
                        <div>
                            <label for="peminatan_id" class="field-label">Peminatan</label>
                            <select id="peminatan_id" name="peminatan_id" class="field-input" @error('peminatan_id') aria-invalid="true" @enderror>
                                @foreach ($peminatan as $p)
                                    <option value="{{ $p->id }}" @selected($peminatanTerpilih == $p->id)>{{ $p->kode }} · {{ $p->nama }}</option>
                                @endforeach
                            </select>
                            @error('peminatan_id') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="job_profile_id" class="field-label">Job profile yang dituju</label>
                            <select id="job_profile_id" name="job_profile_id" class="field-input"
                                data-opsi-per-induk='@json($jobPerPeminatan)' data-induk="peminatan_id"
                                data-placeholder-kosong="Pilih peminatan dulu" data-placeholder="Pilih job profile"
                                @error('job_profile_id') aria-invalid="true" @enderror>
                                @foreach ($jobOptions as $job)
                                    <option value="{{ $job['id'] }}" @selected($jobTerpilih == $job['id'])>{{ $job['nama'] }}</option>
                                @endforeach
                            </select>
                            @error('job_profile_id') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </details>

                {{-- Data akademik (hanya tampil) --}}
                <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                        Data akademik <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
                    </summary>
                    <div class="mt-4">@include('mahasiswa._data-akademik', ['tabAktif' => $kodeAktif])</div>
                </details>

                {{-- Data non-akademik (ubah / hapus / tambah) --}}
                <details open class="group rounded-3xl border border-[#eee] p-6 shadow-soft">
                    <summary class="flex cursor-pointer list-none items-center justify-between text-base font-medium text-ink [&::-webkit-details-marker]:hidden">
                        Data non-akademik <x-icon name="arrow-up" class="rotate-180 transition group-open:rotate-0" />
                    </summary>
                    <div class="mt-4 space-y-4">
                        <div data-daftar-kegiatan class="space-y-4">
                            @foreach ($blok as $key => $data)
                                @include('mahasiswa.profil-karier._kegiatan', ['key' => $key, 'data' => $data, 'buktiLama' => isset($data['id']) ? ($buktiLama[$data['id']] ?? null) : null] + $partial)
                            @endforeach
                        </div>
                        <p data-kegiatan-kosong class="hidden rounded-xl border border-dashed border-[#e1e3e6] p-4 text-center text-sm text-muted">Belum ada kegiatan.</p>
                        <button type="button" data-tambah-kegiatan
                            class="flex h-12 w-full items-center justify-center rounded-xl border-[1.5px] border-dashed border-brand bg-[#f2f4ff] text-sm font-medium text-brand transition hover:bg-brand/10">
                            +&nbsp;&nbsp;Tambah kegiatan lain
                        </button>
                    </div>
                </details>
            </div>

            <div class="flex justify-end">
                <div class="grid w-full max-w-[330px] grid-cols-2 gap-4">
                    <a href="{{ route('mahasiswa.status-verifikasi.show', $pengajuan->nomor) }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary p-4">Resubmit</button>
                </div>
            </div>

            <template data-template-kegiatan>
                @include('mahasiswa.profil-karier._kegiatan', ['key' => '__KEY__', 'data' => []] + $partial)
            </template>
        </form>
    </div>
</x-layouts.app>
