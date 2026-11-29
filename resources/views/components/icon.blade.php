@props(['name', 'size' => 20])

<img src="{{ asset("images/icons/{$name}.svg") }}" alt="" width="{{ $size }}" height="{{ $size }}"
    {{ $attributes->merge(['class' => 'shrink-0']) }}>
