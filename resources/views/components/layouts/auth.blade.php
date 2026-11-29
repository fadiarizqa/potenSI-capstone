@props(['title' => 'Masuk', 'width' => 'max-w-md'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · PotenSI</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-gray-900 antialiased">
    <div class="flex min-h-screen gap-6 p-4 lg:p-6">
        <aside class="relative hidden w-[46%] max-w-[680px] shrink-0 flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-b from-[#0a4bd8] via-[#0b1f5c] to-[#0b0b0f] p-10 text-white lg:flex">
            <div class="flex items-center gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-[9px] bg-brand"><x-icon name="logogram" /></span>
                <span class="text-xl font-semibold tracking-tight">PotenSI</span>
            </div>

            <div class="relative mx-auto my-10 h-100 w-full max-w-md" aria-hidden="true">
                <div class="absolute top-0 left-0 w-60 rounded-2xl bg-white p-4 text-gray-900 shadow-xl">
                    <p class="text-[11px] text-muted">Kecocokan tertinggi dengan job role</p>
                    <div class="mt-1 flex items-center justify-between">
                        <p class="text-base font-medium">Software Engineer</p>
                        <div class="grid size-16 place-items-center rounded-full border-[6px] border-navy border-r-gray-200 text-base">82%</div>
                    </div>
                    <span class="mt-2 inline-block rounded-full bg-gray-100 px-2 py-0.5 text-[10px]">Peminatan terpilih: EISD</span>
                </div>
                <div class="absolute top-48 left-40 w-60 rounded-2xl bg-white p-4 text-gray-900 shadow-xl">
                    <p class="text-[11px] text-muted">Kompetensi terpenuhi</p>
                    <p class="mt-1 text-3xl">9 <span class="text-sm text-muted">/14</span></p>
                    <div class="mt-3 flex gap-1.5">
                        @for ($i = 0; $i < 14; $i++)
                            <span class="size-2 rounded-full {{ $i < 9 ? 'bg-navy' : 'bg-gray-200' }}"></span>
                        @endfor
                    </div>
                </div>
                <div class="absolute top-85 left-4 flex items-center gap-3 rounded-full bg-white py-2.5 pr-8 pl-3 text-gray-900 shadow-xl">
                    <span class="grid size-7 place-items-center rounded-full bg-green-100"><x-icon name="check" size="16" /></span>
                    <div>
                        <p class="text-xs font-medium">Sertifikat diverifikasi Prodi</p>
                        <p class="text-[10px] text-muted">Baru saja</p>
                    </div>
                </div>
            </div>

            <div>
                <h2 class="text-4xl leading-tight font-medium tracking-tight">Satu tempat untuk<br>talenta Sistem Informasi.</h2>
                <p class="mt-4 max-w-md text-sm text-white/70">Mahasiswa melihat kecocokan karier, Prodi memverifikasi data dan memantau kesiapan tiap angkatan.</p>
            </div>
        </aside>

        <main class="flex flex-1 items-center justify-center py-8">
            <div class="w-full {{ $width }}">
                <p class="mb-8 flex items-center gap-3 text-xl font-semibold tracking-tight lg:hidden">
                    <span class="grid size-9 shrink-0 place-items-center rounded-[9px] bg-brand"><x-icon name="logogram" /></span>
                    PotenSI
                </p>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
