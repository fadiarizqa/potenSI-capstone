{{--
    Pilihan skill pendukung (chip, maks. $maks). Skill yang sedang jadi "utama" otomatis tidak bisa dipilih.
    Variabel: $name (nama input), $id, $label, $skills, $terpilih (array id), $utamaId (id elemen select skill utama), $maks
--}}
@php($terpilih = array_map('strval', (array) $terpilih))

<div data-pendukung data-maks="{{ $maks }}" data-utama="{{ $utamaId }}" class="relative">
    <span id="{{ $id }}-label" class="field-label">{{ $label }} <span class="font-normal text-muted">(opsional, maks. {{ $maks }})</span></span>

    <button type="button" data-pendukung-toggle aria-haspopup="listbox" aria-expanded="false" aria-labelledby="{{ $id }}-label"
        @error(rtrim(str_replace(['[', ']'], ['.', ''], $name), '.')) aria-invalid="true" @enderror
        class="field-input relative flex min-h-[50px] flex-wrap items-center gap-1 pr-11 text-left">
        <span data-chips class="contents"></span>
        <span data-placeholder class="text-[#575b61]">Pilih skill pendukung</span>
        <img src="{{ asset('images/icons/arrow-down.svg') }}" alt="" width="12" height="12" class="absolute top-1/2 right-4 -translate-y-1/2">
    </button>

    <div data-pendukung-panel role="listbox" aria-multiselectable="true" aria-labelledby="{{ $id }}-label"
        class="absolute z-20 mt-1 hidden max-h-64 w-full overflow-y-auto rounded-xl border border-line bg-white p-1 shadow-card">
        @foreach ($skills as $skill)
            <label class="flex cursor-pointer items-start gap-2 rounded-lg px-3 py-2 text-sm text-ink hover:bg-surface has-disabled:cursor-not-allowed has-disabled:opacity-40">
                <input type="checkbox" name="{{ $name }}" value="{{ $skill->kode_kompetensi }}" data-nama="{{ $skill->nama_kompetensi }}"
                    class="mt-0.5 size-4 shrink-0 accent-brand" @checked(in_array($skill->kode_kompetensi, $terpilih, true))>
                {{ $skill->nama_kompetensi }}
            </label>
        @endforeach
    </div>

    @php($kunciError = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.'))
    @error($kunciError) <p class="field-error">{{ $message }}</p> @enderror
</div>
