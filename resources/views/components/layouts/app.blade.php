@props(['title'])

@php
    $user = auth()->user();
    // Menu sidebar per role. 'route' => null berarti halamannya belum dibuat.
    // 'icon' = nama file di public/images/icons; versi putih untuk menu aktif pakai akhiran "-active".
    // 'aktif' (opsional) = pola nama route yang membuat menu ini tampil aktif, mis. semua langkah Profil Karier.
    $menu = $user->isAdminProdi()
        ? [
            ['label' => 'Dashboard', 'route' => 'prodi.dashboard', 'icon' => 'element-3'],
            ['label' => 'Approval', 'route' => 'prodi.approval.index', 'aktif' => 'prodi.approval.*', 'icon' => 'teacher'],
            ['label' => 'Data mahasiswa', 'route' => 'prodi.data-mahasiswa.index', 'aktif' => 'prodi.data-mahasiswa.*', 'icon' => 'chart'],
        ]
        : [
            ['label' => 'Dashboard', 'route' => 'mahasiswa.dashboard', 'icon' => 'element-3'],
            ['label' => 'Profil Karier', 'route' => 'mahasiswa.profil-karier.profil', 'aktif' => 'mahasiswa.profil-karier.*', 'icon' => 'teacher'],
            ['label' => 'Status Verifikasi', 'route' => 'mahasiswa.status-verifikasi.index', 'aktif' => 'mahasiswa.status-verifikasi.*', 'icon' => 'chart'],
        ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · PotenSI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-gray-900 antialiased">
    <div class="flex min-h-screen gap-6 p-4 lg:p-6">
        {{-- Sidebar (Figma: "Sidebar - Mahasiswa" / "Sidebar - Prodi") --}}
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
                            @unless ($item['route']) aria-disabled="true" title="Segera hadir" @endunless>
                            <x-icon :name="$item['icon'].($active ? '-active' : '')" />
                            {{ $item['label'] }}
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
            {{-- Top bar (Figma: tinggi 64px, sudut 24px) --}}
            <header class="flex h-16 items-center justify-between rounded-3xl bg-white p-3">
                <h1 class="px-2 text-xl leading-[1.3] font-medium text-[#18181b]">{{ $title }}</h1>
                <div class="flex items-center gap-2.5">
                    <div class="text-right">
                        <p class="text-sm font-medium text-ink">{{ $user->name }}</p>
                        <p class="mt-0.5 text-xs text-muted">{{ $user->identifier() }}</p>
                    </div>
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-navy text-sm font-semibold text-white">{{ $user->initials() }}</span>
                    {{-- Logout untuk layar kecil (sidebar tersembunyi) --}}
                    <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                        @csrf
                        <button type="submit" class="pl-2 text-sm text-muted underline">Logout</button>
                    </form>
                </div>
            </header>

            @if (session('status'))
                <div role="status" class="rounded-2xl border border-green-200 bg-green-50 px-5 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <main>{{ $slot }}</main>

            {{-- Popup sukses dari session, mis. setelah registrasi: ->with('popup', ['judul' => ..., 'pesan' => ..., 'tombol' => ...]) --}}
            @if (session('popup'))
                <x-popup-sukses :judul="session('popup')['judul']" :pesan="session('popup')['pesan'] ?? null"
                    :tombol="session('popup')['tombol'] ?? 'Tutup'" :link="session('popup')['link'] ?? null"
                    :tombol-kedua="session('popup')['tombolKedua'] ?? null" :link-kedua="session('popup')['linkKedua'] ?? null" />
            @endif
        </div>
    </div>
</body>
</html>
