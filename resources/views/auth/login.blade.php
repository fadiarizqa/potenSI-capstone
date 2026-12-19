<x-layouts.auth title="Masuk">
    <div class="space-y-3">
        <p class="text-sm text-muted">Selamat datang kembali</p>
        <h1 class="text-[40px] leading-tight font-medium tracking-[-0.04em] text-ink">Masuk ke <span class="text-navy">PotenSI</span></h1>
        <p class="text-sm leading-normal text-muted">Gunakan NIM (mahasiswa) atau username (admin Prodi). Kamu otomatis diarahkan sesuai peran akun.</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-6" novalidate>
        @csrf

        <div>
            <label for="login" class="field-label">NIM/Username <x-wajib /></label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
                placeholder="Masukkan NIM/Username" class="field-input"
                @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
            @error('login')
                <p id="login-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="field-label">Password <x-wajib /></label>
            <x-password-input name="password" placeholder="Masukkan password" required />
        </div>

        <button type="submit" class="btn-primary p-4">Masuk</button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Belum memiliki akun? <a href="{{ route('register') }}" class="font-medium text-navy hover:underline">Daftar akun</a>
    </p>
</x-layouts.auth>
