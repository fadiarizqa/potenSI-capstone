{{-- Inisial nama pengguna di lingkaran. --}}
@props(['inisial' => ''])

<span {{ $attributes->class('grid shrink-0 place-items-center rounded-full bg-navy font-semibold text-white') }} aria-hidden="true">{{ $inisial }}</span>
