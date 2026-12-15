<x-layouts.auth title="Masuk">
    <p class="text-sm text-muted">Selamat datang kembali</p>
    <h1 class="mt-2 text-4xl font-medium tracking-tight">Masuk ke <span class="text-navy">PotenSI</span></h1>
    <p class="mt-4 text-sm text-muted">Gunakan NIM (mahasiswa) atau username (admin Prodi). Kamu otomatis diarahkan sesuai peran akun.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" novalidate>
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


        <button type="submit" class="btn-primary">Masuk</button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Belum memiliki akun? <a href="{{ route('register') }}" class="font-medium text-navy hover:underline">Daftar akun</a>
    </p>
</x-layouts.auth>
