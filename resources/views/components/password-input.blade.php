@props(['name', 'id' => null, 'placeholder' => '', 'autocomplete' => 'current-password'])

@php($id ??= $name)

<div class="relative">
    <input
        type="password"
        id="{{ $id }}"
        name="{{ $name }}"
        placeholder="{{ $placeholder }}"
        autocomplete="{{ $autocomplete }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->merge(['class' => 'field-input pr-12']) }}
    >
    <button type="button" data-toggle-password="{{ $id }}" aria-label="Tampilkan password" aria-pressed="false"
        class="group absolute inset-y-0 right-0 grid w-12 place-items-center">
        <x-icon name="eye" class="opacity-60 transition group-hover:opacity-100 group-aria-pressed:opacity-100" />
    </button>
</div>
@error($name)
    <p id="{{ $id }}-error" class="field-error">{{ $message }}</p>
@enderror
