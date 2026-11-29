{{-- Paginasi (Figma: ‹ 1 2 3 … 47 ›). Pakai: {{ $paginator->links('components.pagination') }} --}}
@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="flex items-center gap-1 text-sm">
        @php($kelas = 'grid size-8 place-items-center rounded-lg')
        @if ($paginator->onFirstPage())
            <span class="{{ $kelas }} text-[#c9cdd6]" aria-hidden="true">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" class="{{ $kelas }} text-muted hover:bg-surface">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $kelas }} text-muted">…</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="{{ $kelas }} bg-brand font-medium text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="{{ $kelas }} text-ink hover:bg-surface">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya" class="{{ $kelas }} text-muted hover:bg-surface">›</a>
        @else
            <span class="{{ $kelas }} text-[#c9cdd6]" aria-hidden="true">›</span>
        @endif
    </nav>
@endif
