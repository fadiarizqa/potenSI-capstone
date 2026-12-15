<x-layouts.auth title="Nilai akademik" width="max-w-2xl">
    <div class="mb-6 grid grid-cols-2 gap-2" aria-hidden="true">
        <span class="h-1 rounded-full bg-brand"></span>
        <span class="h-1 rounded-full bg-brand"></span>
    </div>

    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-muted">Satu langkah lagi!</p>
        <span class="shrink-0 rounded-full bg-brand/10 px-3 py-1 text-xs font-medium text-brand">Langkah 2/2</span>
    </div>
    <h1 class="mt-2 text-4xl font-medium tracking-tight">Unggah nilai akademik</h1>
    <p class="mt-4 text-sm text-muted">
        Pilih indeks mata kuliah wajib yang sudah kamu ambil, sesuai KHS. Mata kuliah yang belum diambil sesuai angkatanmu
        (saat ini semester {{ $semester }}) otomatis dinonaktifkan.
    </p>

    <form method="POST" action="{{ route('register.akademik.store') }}" enctype="multipart/form-data" class="mt-6" novalidate>
        @csrf

        <div class="rounded-2xl bg-white p-5 shadow-sm">
            @include('mahasiswa._form-akademik')
        </div>

        <div class="mt-6 grid grid-cols-2 gap-4">
            <a href="{{ route('register') }}"
                class="inline-flex items-center justify-center rounded-xl border border-brand px-4 py-3 text-sm font-medium text-brand hover:bg-brand/5">Kembali</a>
            <button type="submit" class="btn-primary">Daftar</button>
        </div>
    </form>
</x-layouts.auth>
