@props(['steps', 'current'])

<ol class="flex items-start justify-center gap-1" aria-label="Langkah pengisian">
    @foreach ($steps as $i => $label)
        @php($nomor = $i + 1)
        @php($selesai = $nomor <= $current)
        @if ($i > 0)
            <li aria-hidden="true" class="pt-4">
                <span @class(['block h-0 w-6 border-t-[1.5px] sm:w-16', 'border-brand' => $selesai, 'border-[#eee]' => ! $selesai])></span>
            </li>
        @endif
        <li class="flex w-[84px] flex-col items-center gap-2 sm:w-[120px] sm:gap-4" @if ($nomor === $current) aria-current="step" @endif>
            <span @class([
                'grid size-8 place-items-center rounded-full text-base leading-none font-semibold',
                'bg-brand text-white' => $selesai,
                'border-[1.5px] border-[#e1e3e6] bg-white text-[#999ca0]' => ! $selesai,
            ])>{{ $nomor }}</span>
            <span class="text-center text-xs leading-[1.2] font-medium text-[#1f1f1f] sm:text-base sm:whitespace-nowrap">{{ $label }}</span>
        </li>
    @endforeach
</ol>
