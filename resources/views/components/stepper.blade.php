{{--
    Stepper horizontal (Figma: "Horizontal Stepper").
    <x-stepper :steps="['Profil dan Peminatan', 'Akademik', 'Non-Akademik']" :current="2" />
--}}
@props(['steps', 'current'])

<ol class="flex items-start justify-center gap-1" aria-label="Langkah pengisian">
    @foreach ($steps as $i => $label)
        @php($nomor = $i + 1)
        @php($selesai = $nomor <= $current)
        @if ($i > 0)
            <li aria-hidden="true" class="pt-4">
                <span @class(['block h-0 w-16 border-t-[1.5px]', 'border-brand' => $selesai, 'border-[#eee]' => ! $selesai])></span>
            </li>
        @endif
        <li class="flex w-[120px] flex-col items-center gap-4" @if ($nomor === $current) aria-current="step" @endif>
            <span @class([
                'grid size-8 place-items-center rounded-full text-base leading-none font-semibold',
                'bg-brand text-white' => $selesai,
                'border-[1.5px] border-[#e1e3e6] bg-white text-[#999ca0]' => ! $selesai,
            ])>{{ $nomor }}</span>
            <span class="text-center text-base leading-[1.2] font-medium whitespace-nowrap text-[#1f1f1f]">{{ $label }}</span>
        </li>
    @endforeach
</ol>
