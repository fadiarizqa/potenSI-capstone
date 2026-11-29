{{--
    Ikon dari desain Figma (vuesax), file-nya di public/images/icons/{name}.svg.
    Pakai: <x-icon name="eye" />  atau  <x-icon name="upload" size="24" class="..." />
    Ikon dekoratif (alt kosong); beri label di elemen induknya (mis. aria-label pada tombol).
--}}
@props(['name', 'size' => 20])

<img src="{{ asset("images/icons/{$name}.svg") }}" alt="" width="{{ $size }}" height="{{ $size }}"
    {{ $attributes->merge(['class' => 'shrink-0']) }}>
