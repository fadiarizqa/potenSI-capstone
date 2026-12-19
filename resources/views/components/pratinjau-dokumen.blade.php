{{--
    Revisi M6: satu jendela pratinjau untuk KHS dan bukti kegiatan, baik file yang baru dipilih (belum dikirim)
    maupun yang sudah tersimpan. Dibuka oleh elemen [data-pratinjau]; isinya diatur resources/js/app.js.
--}}
<dialog id="pratinjau-dokumen" data-modal data-pratinjau-dialog aria-labelledby="pratinjau-judul"
    class="m-auto flex h-[min(88vh,900px)] w-[960px] max-w-[calc(100%-2rem)] flex-col overflow-hidden rounded-[20px] bg-white p-0 text-ink shadow-[0_16px_40px_rgba(0,0,0,0.16)] backdrop:bg-[#0f121a]/45 backdrop:backdrop-blur-[2px] not-open:hidden">
    <div class="flex items-center gap-3 border-b border-garis px-5 py-4">
        <x-icon name="file-pdf" size="32" />
        <div class="min-w-0 flex-1">
            <p id="pratinjau-judul" data-pratinjau-nama class="truncate text-sm font-semibold"></p>
            <p data-pratinjau-ket class="text-xs text-muted"></p>
        </div>
        <a data-pratinjau-tab href="#" target="_blank" rel="noopener" class="text-sm font-medium whitespace-nowrap text-brand hover:underline">Buka di tab baru</a>
        <button type="button" data-tutup-modal class="tombol-x" aria-label="Tutup pratinjau">✕</button>
    </div>
    <div data-pratinjau-isi class="relative min-h-0 flex-1 overflow-auto bg-surface"></div>
</dialog>
