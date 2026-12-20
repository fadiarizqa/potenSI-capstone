{{--
    Registrasi langkah 2 (nilai) & 3 (KHS) dalam satu form; JS berpindah langkah tanpa reload.
    Revisi M1: nilai diisi per peminatan dengan penanda sudah/belum lengkap. Revisi M2: KHS di akhir.
--}}
@php($mulaiDiKhs = $errors->has('khs') && ! collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'indeks.')))

<x-layouts.auth title="Nilai akademik" width="lg:w-[704px]" kartu-lebar>
    <form method="POST" action="{{ route('register.akademik.store') }}" enctype="multipart/form-data" novalidate
        data-wizard-registrasi data-langkah-awal="{{ $mulaiDiKhs ? 'khs' : 'nilai' }}" data-url-sebelumnya="{{ route('register') }}">
        @csrf

        <section data-langkah="nilai" @class(['space-y-4', 'hidden' => $mulaiDiKhs])>
            <div>
                @include('auth._langkah', ['langkah' => 2])
                <h1 class="mt-3 text-4xl font-medium tracking-[-0.04em] text-ink sm:text-[44px]">Unggah nilai akademik</h1>
                <p class="mt-3 text-base text-muted">
                    Isi indeks mata kuliah wajib yang sudah kamu ambil. Mata kuliah yang belum diambil sesuai angkatanmu
                    (saat ini semester {{ $semester }}) otomatis dinonaktifkan.
                </p>
            </div>

            @include('mahasiswa._form-akademik', ['registrasi' => true, 'denganKhs' => false])

            <div class="grid grid-cols-2 gap-4">
                <button type="button" data-wizard-kembali class="btn-secondary">Kembali</button>
                <button type="button" data-wizard-lanjut class="btn-primary p-4">Selanjutnya</button>
            </div>
        </section>

        <section data-langkah="khs" @class(['space-y-4', 'hidden' => ! $mulaiDiKhs])>
            <div>
                @include('auth._langkah', ['langkah' => 3])
                <h1 class="mt-3 text-4xl font-medium tracking-[-0.04em] text-ink sm:text-[44px]">Unggah KHS</h1>
                <p class="mt-3 text-base text-muted">Unggah KHS untuk memverifikasi nilai inputan kamu.</p>
            </div>

            <div data-peminatan-belum-lengkap role="status"
                class="hidden rounded-xl border border-[#f2d9a6] bg-[#fdf6e7] px-4 py-3 text-sm text-[#7a5300]"></div>

            @include('mahasiswa._form-khs')

            <div class="grid grid-cols-2 gap-4">
                <button type="button" data-wizard-kembali-nilai class="btn-secondary">Kembali</button>
                <button type="submit" class="btn-primary p-4">Daftar</button>
            </div>
        </section>
    </form>
</x-layouts.auth>
