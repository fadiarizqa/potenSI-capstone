@props(['title'])

@php
    $user = auth()->user();
    $menu = $user->isAdminProdi()
        ? [
            ['label' => 'Dashboard', 'route' => 'prodi.dashboard', 'icon' => 'element-3'],
            ['label' => 'Approval Akademik', 'route' => 'prodi.verifikasi-akademik.index', 'aktif' => 'prodi.verifikasi-akademik.*', 'icon' => 'akademik', 'pendek' => 'Akademik'],
            ['label' => 'Approval Kecocokan', 'route' => 'prodi.approval.index', 'aktif' => 'prodi.approval.*', 'icon' => 'teacher', 'pendek' => 'Kecocokan'],
            ['label' => 'Data mahasiswa', 'route' => 'prodi.data-mahasiswa.index', 'aktif' => 'prodi.data-mahasiswa.*', 'icon' => 'chart', 'pendek' => 'Mahasiswa'],
        ]
        : [
            ['label' => 'Dashboard', 'route' => 'mahasiswa.dashboard', 'icon' => 'element-3'],
            ['label' => 'Profil Karier', 'route' => 'mahasiswa.profil-karier.profil', 'aktif' => 'mahasiswa.profil-karier.*', 'icon' => 'teacher',
                // Revisi M3: tanda gembok selama data akademik belum disetujui Prodi.
                'terkunci' => ! $user->mahasiswa?->akademikTerverifikasi(), 'ketTerkunci' => 'Terbuka setelah data akademik disetujui Prodi'],
            ['label' => 'Status Verifikasi', 'route' => 'mahasiswa.status-verifikasi.index', 'aktif' => 'mahasiswa.status-verifikasi.*', 'icon' => 'chart', 'pendek' => 'Status'],
            ['label' => 'Profil Saya', 'route' => 'mahasiswa.profil', 'aktif' => ['mahasiswa.profil', 'mahasiswa.profil.*'], 'icon' => 'user', 'pendek' => 'Profil'],
        ];
@endphp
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
    <div class="flex min-h-screen gap-6 p-4 pb-28 lg:p-6">
        <aside class="sticky top-6 hidden h-[calc(100vh-3rem)] w-[248px] shrink-0 flex-col justify-between overflow-y-auto rounded-3xl bg-white px-[13px] py-[14px] shadow-card lg:flex">
            <div class="flex flex-col gap-[76px]">
                <div class="flex items-center gap-3 p-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-[9px] bg-brand"><x-icon name="logogram" /></span>
                    <span class="text-2xl font-medium tracking-[-0.04em] text-ink">PotenSI</span>
                </div>

                <nav class="flex flex-col gap-1">
                    @foreach ($menu as $item)
                        @php($active = $item['route'] && request()->routeIs($item['aktif'] ?? $item['route']))
                        <a href="{{ $item['route'] ? route($item['route']) : '#' }}"
                            @class([
                                'flex items-center gap-2 rounded-xl p-4 text-sm font-medium tracking-[-0.01em] transition',
                                'bg-brand text-white' => $active,
                                'text-muted hover:bg-gray-50' => ! $active && $item['route'],
                                'cursor-not-allowed text-muted' => ! $item['route'],
                            ])
                            @if ($active) aria-current="page" @endif
                            @unless ($item['route']) aria-disabled="true" title="Segera hadir" @endunless
                            @if ($item['terkunci'] ?? false) title="{{ $item['ketTerkunci'] }}" @endif>
                            <x-icon :name="$item['icon'].($active ? '-active' : '')" />
                            {{ $item['label'] }}
                            @if ($item['terkunci'] ?? false)
                                <x-icon :name="$active ? 'lock-active' : 'lock'" size="16" class="ml-auto" />
                                <span class="sr-only">(terkunci: {{ $item['ketTerkunci'] }})</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-5 py-3 text-sm leading-[22px] font-medium tracking-[-0.02em] text-subtle transition hover:bg-gray-50">
                    <x-icon name="logout" />
                    Logout
                </button>
            </form>
        </aside>

        <div class="min-w-0 flex-1 space-y-6">
            <header class="flex min-h-16 items-center justify-between gap-3 rounded-3xl bg-white p-3">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="grid size-8 shrink-0 place-items-center rounded-[8px] bg-brand lg:hidden"><x-icon name="logogram" size="16" /></span>
                    <h1 class="truncate px-1 text-base leading-[1.3] font-medium text-[#18181b] sm:px-2 sm:text-xl">{{ $title }}</h1>
                </div>
                <div class="flex shrink-0 items-center gap-2.5">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-medium text-ink">{{ $user->name }}</p>
                        <p class="mt-0.5 text-xs text-muted">{{ $user->identifier() }}</p>
                    </div>
                    @if ($user->mahasiswa)
                        <a href="{{ route('mahasiswa.profil') }}" title="Profil Saya" class="rounded-full transition hover:ring-2 hover:ring-brand/30">
                            <x-avatar :url="$user->mahasiswa->fotoUrl()" :inisial="$user->initials()" :nama="$user->name" class="size-10 text-sm" />
                        </a>
                    @else
                        <x-avatar :inisial="$user->initials()" :nama="$user->name" class="size-10 text-sm" />
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                        @csrf
                        <button type="submit" aria-label="Logout" title="Logout" class="grid size-10 place-items-center rounded-full text-subtle transition hover:bg-gray-50">
                            <x-icon name="logout" />
                        </button>
                    </form>
                </div>
            </header>

            @if (session('status'))
                <div role="status" class="rounded-2xl border border-green-200 bg-green-50 px-5 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <main class="halaman-masuk">{{ $slot }}</main>

            @if (session('popup'))
                <x-popup-sukses :judul="session('popup')['judul']" :pesan="session('popup')['pesan'] ?? null"
                    :tombol="session('popup')['tombol'] ?? 'Tutup'" :link="session('popup')['link'] ?? null"
                    :tombol-kedua="session('popup')['tombolKedua'] ?? null" :link-kedua="session('popup')['linkKedua'] ?? null" />
            @endif
        </div>
    </div>

    {{-- Navigasi bawah untuk layar kecil: sidebar hanya tampil mulai lebar lg. --}}
    <nav aria-label="Menu utama" class="fixed inset-x-3 bottom-3 z-40 rounded-2xl bg-white/95 p-1.5 shadow-[0_8px_30px_-6px_rgba(15,18,26,0.18)] ring-1 ring-garis backdrop-blur-sm lg:hidden">
        <ul class="flex items-stretch justify-around gap-1">
            @foreach ($menu as $item)
                @php($active = request()->routeIs($item['aktif'] ?? $item['route']))
                <li class="min-w-0 flex-1">
                    <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                        @class([
                            'flex flex-col items-center gap-1 rounded-xl px-1 py-2 text-[11px] leading-tight font-medium transition',
                            'bg-brand text-white' => $active,
                            'text-muted hover:bg-gray-50' => ! $active,
                        ])>
                        <span class="relative">
                            <x-icon :name="$item['icon'].($active ? '-active' : '')" />
                            @if ($item['terkunci'] ?? false)
                                <span class="absolute -top-1 -right-2 grid size-4 place-items-center rounded-full bg-white ring-1 ring-garis">
                                    <x-icon name="lock" size="10" />
                                </span>
                                <span class="sr-only">(terkunci)</span>
                            @endif
                        </span>
                        <span class="max-w-full truncate">{{ $item['pendek'] ?? $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    <x-pratinjau-dokumen />
</body>
</html>
