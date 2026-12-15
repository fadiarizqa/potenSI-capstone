<x-layouts.auth title="Daftar akun" width="max-w-2xl">
    <div class="mb-6 grid grid-cols-2 gap-2" aria-hidden="true">
        <span class="h-1 rounded-full bg-brand"></span>
        <span class="h-1 rounded-full bg-line"></span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-muted">Selamat Datang, Mahasiswa!</p>
        <span class="shrink-0 rounded-full bg-brand/10 px-3 py-1 text-xs font-medium text-brand">Langkah 1/2</span>
    </div>
    <h1 class="mt-2 text-4xl font-medium tracking-tight">Daftar akun PotenSI</h1>
    <p class="mt-4 text-sm text-muted">Lengkapi identitas dan buat password untuk akun mahasiswamu. Kolom bertanda <x-wajib /> wajib diisi.</p>

    @php
        $text = [
            ['nim', 'NIM', 'Masukkan NIM', 'text', 'off', 'NIM akan jadi username saat masuk.'],
            ['name', 'Nama lengkap', 'Masukkan nama lengkap', 'text', 'name', null],
            ['email', 'Email', 'Masukkan email', 'email', 'email', null],
            ['phone', 'No. telepon', 'Masukkan no. telepon', 'tel', 'tel', null],
        ];
    @endphp

    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-5" novalidate>
        @csrf

        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($text as [$field, $label, $placeholder, $type, $autocomplete, $hint])
                <div>
                    <label for="{{ $field }}" class="field-label">{{ $label }} <x-wajib /></label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $akun[$field] ?? '') }}" required
                        placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" class="field-input"
                        @if ($field === 'nim') inputmode="numeric" @endif
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                    @error($field)
                        <p id="{{ $field }}-error" class="field-error">{{ $message }}</p>
                    @else
                        @if ($hint) <p class="field-hint">{{ $hint }}</p> @endif
                    @enderror
                </div>
            @endforeach

            <div>
                <label for="angkatan" class="field-label">Angkatan <x-wajib /></label>
                <select id="angkatan" name="angkatan" required class="field-input" @error('angkatan') aria-invalid="true" @enderror>
                    <option value="" disabled @selected(! old('angkatan', $akun['angkatan'] ?? null))>Pilih angkatan</option>
                    @foreach ($angkatanOptions as $year)
                        <option value="{{ $year }}" @selected(old('angkatan', $akun['angkatan'] ?? null) == $year)>{{ $year }}</option>
                    @endforeach
                </select>
                @error('angkatan') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="kelas" class="field-label">Kelas <x-wajib /></label>
                @php
                    $angkatanTerpilih = old('angkatan', $akun['angkatan'] ?? null);
                    $kelasTerpilih = old('kelas', $akun['kelas'] ?? null);
                    $kelasOptions = $kelasPerAngkatan[$angkatanTerpilih] ?? [];
                @endphp
                <select id="kelas" name="kelas" required class="field-input"
                    data-kelas-per-angkatan='@json($kelasPerAngkatan)'
                    @disabled(! $kelasOptions)
                    @error('kelas') aria-invalid="true" @enderror>
                    <option value="" disabled @selected(! in_array($kelasTerpilih, $kelasOptions, true))>
                        {{ $kelasOptions ? 'Pilih kelas' : 'Pilih angkatan dulu' }}
                    </option>
                    @foreach ($kelasOptions as $kelas)
                        <option value="{{ $kelas }}" @selected($kelasTerpilih === $kelas)>{{ $kelas }}</option>
                    @endforeach
                </select>
                @error('kelas') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="field-label">Password <x-wajib /></label>
                <x-password-input name="password" placeholder="Buat password" autocomplete="new-password" required />
                @unless ($errors->has('password'))
                    <p class="field-hint">Min. 8 karakter, kombinasi huruf dan angka</p>
                @endunless
            </div>

            <div>
                <label for="password_confirmation" class="field-label">Konfirmasi password <x-wajib /></label>
                <x-password-input name="password_confirmation" placeholder="Ulangi password" autocomplete="new-password" required />
            </div>
        </div>

        <button type="submit" class="btn-primary">Lanjut ke nilai akademik</button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-navy hover:underline">Masuk</a>
    </p>
</x-layouts.auth>
