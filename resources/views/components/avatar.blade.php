{{-- Foto profil mahasiswa, atau inisial kalau belum ada foto. --}}
@props(['url' => null, 'inisial' => '', 'nama' => ''])

@if ($url)
    <img src="{{ $url }}" alt="Foto {{ $nama }}" loading="lazy" {{ $attributes->class('shrink-0 rounded-full object-cover ring-2 ring-white') }}>
@else
    <span {{ $attributes->class('grid shrink-0 place-items-center rounded-full bg-navy font-semibold text-white') }} aria-hidden="true">{{ $inisial }}</span>
@endif
