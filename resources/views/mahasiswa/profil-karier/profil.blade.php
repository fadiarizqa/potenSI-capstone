{{-- Profil Karier · Langkah 1 (Figma: "Profil Karier") --}}
<x-layouts.app title="Profil Karier Mahasiswa">
    <div class="space-y-6">
        <x-stepper :steps="['Profil dan Peminatan', 'Akademik', 'Non-Akademik']" :current="1" />

        <div>
            <h2 class="text-[28px] font-medium tracking-[-0.04em] text-ink">Input data profil dan peminatan</h2>
            <p class="mt-1 text-sm text-muted">Data akan diverifikasi Prodi sebelum dihitung ke profil talenta.</p>
        </div>

        @include('mahasiswa.profil-karier._menunggu')

        <form method="POST" action="{{ route('mahasiswa.profil-karier.profil.store') }}" class="card" novalidate>
            @csrf
            {{-- Selama masih ada pengajuan menunggu verifikasi, seluruh isian & tombol dinonaktifkan --}}
            <fieldset class="space-y-5" @disabled($menunggu)>

            <div>
                <label for="nim" class="field-label">NIM</label>
                <input id="nim" type="text" value="{{ $user->nim }}" readonly class="field-input">
            </div>

            <div>
                <label for="nama" class="field-label">Nama Lengkap</label>
                <input id="nama" type="text" value="{{ $user->name }}" readonly class="field-input">
            </div>

            @php
                $peminatanTerpilih = old('peminatan_id', $draft['peminatan_id'] ?? null);
                $jobTerpilih = old('job_profile_id', $draft['job_profile_id'] ?? null);
                $jobOptions = $jobPerPeminatan[$peminatanTerpilih] ?? collect();
            @endphp

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="peminatan_id" class="field-label">Pilihan Peminatan</label>
                    <select id="peminatan_id" name="peminatan_id" required class="field-input"
                        @error('peminatan_id') aria-invalid="true" aria-describedby="peminatan-error" @enderror>
                        <option value="" disabled @selected(! $peminatanTerpilih)>Pilih peminatan</option>
                        @foreach ($peminatan as $p)
                            <option value="{{ $p->id }}" @selected($peminatanTerpilih == $p->id)>{{ $p->kode }} · {{ $p->nama }}</option>
                        @endforeach
                    </select>
                    @error('peminatan_id') <p id="peminatan-error" class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="job_profile_id" class="field-label">Gambaran Job Profile yang Dituju</label>
                    {{-- Opsinya diisi ulang oleh JS saat peminatan berubah (lihat resources/js/app.js) --}}
                    <select id="job_profile_id" name="job_profile_id" required class="field-input"
                        data-opsi-per-induk='@json($jobPerPeminatan)' data-induk="peminatan_id"
                        data-placeholder-kosong="Pilih peminatan dulu" data-placeholder="Pilih job profile"
                        @disabled($jobOptions->isEmpty())
                        @error('job_profile_id') aria-invalid="true" aria-describedby="job-error" @enderror>
                        <option value="" disabled @selected(! $jobOptions->contains('id', (int) $jobTerpilih))>
                            {{ $jobOptions->isEmpty() ? 'Pilih peminatan dulu' : 'Pilih job profile' }}
                        </option>
                        @foreach ($jobOptions as $job)
                            <option value="{{ $job['id'] }}" @selected($jobTerpilih == $job['id'])>{{ $job['nama'] }}</option>
                        @endforeach
                    </select>
                    @error('job_profile_id')
                        <p id="job-error" class="field-error">{{ $message }}</p>
                    @else
                        <p class="field-hint">Pilihan job profile menyesuaikan peminatan yang kamu pilih.</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end pt-6">
                <button type="submit" class="btn-primary w-auto p-4">Selanjutnya</button>
            </div>
            </fieldset>
        </form>
    </div>
</x-layouts.app>
