@props(['title' => 'Masuk', 'width' => 'lg:w-[540px]', 'kartuLebar' => false])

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
{{-- Revisi desain Login & Register: foto kampus penuh layar dengan lapisan biru, kartu form di kanan. --}}
<body class="min-h-screen bg-[#0d2c5a] font-sans text-gray-900 antialiased">
    <div class="relative min-h-screen">
        <img src="{{ asset('images/auth-latar.jpg') }}?v={{ filemtime(public_path('images/auth-latar.jpg')) }}" alt="" class="fixed inset-0 size-full object-cover object-[20%_50%] lg:object-[0%_0%]" aria-hidden="true">
        {{-- Foto & lapisan "fixed" selebar layar: halaman yang panjang (langkah nilai) tidak membuat foto makin ter-zoom. --}}
        <div class="fixed inset-0 bg-[#0d2c5a]/75" aria-hidden="true"></div>

        <div class="relative flex min-h-screen flex-col gap-8 p-5 sm:p-8 lg:flex-row lg:items-center lg:justify-between lg:gap-8 lg:p-16">
            <div class="flex flex-col justify-between gap-10 text-white lg:sticky lg:top-16 lg:h-[calc(100vh-8rem)] lg:max-w-[630px] lg:min-w-0 lg:flex-1 lg:self-start">
                <p class="flex items-center gap-3 text-2xl font-medium tracking-[-0.04em]">
                    <span class="grid size-9 shrink-0 place-items-center rounded-[9px] bg-brand"><x-icon name="logogram" /></span>
                    PotenSI
                </p>

                <div class="hidden space-y-4 lg:block lg:pb-[clamp(0px,calc((100vh_-_860px)*0.6),176px)] lg:[@media(min-aspect-ratio:16/10)]:pb-0">
                    {{-- Ukuran mengikuti tinggi layar (maks. sesuai Figma: 56/24, registrasi 52/20) agar tidak menimpa tulisan di gedung pada layar pendek. --}}
                    <h2 @class(['leading-[1.3] font-medium tracking-[-0.04em]', 'text-[clamp(34px,5.1vh,52px)]' => $kartuLebar, 'text-[clamp(36px,5.5vh,56px)]' => ! $kartuLebar])>Satu tempat untuk<br>talenta Sistem Informasi.</h2>
                    <p @class(['leading-[1.4]', 'text-[clamp(16px,2vh,20px)]' => $kartuLebar, 'text-[clamp(16px,2.3vh,24px)]' => ! $kartuLebar])>Mahasiswa melihat kecocokan karier, Prodi memverifikasi data dan memantau kesiapan tiap angkatan.</p>
                </div>
            </div>

            <main class="auth-kartu w-full shrink-0 rounded-[20px] bg-white p-6 sm:p-8 {{ $width }}">
                {{ $slot }}
            </main>
        </div>
    </div>
    <x-pratinjau-dokumen />
</body>
</html>
