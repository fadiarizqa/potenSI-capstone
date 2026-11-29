<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\KategoriKegiatan;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi kegiatan non-akademik, dipakai bersama oleh submit Profil Karier dan resubmit.
 */
trait ValidasiKegiatan
{
    /** Batas jumlah skill pendukung per kegiatan. */
    protected const MAKS_PENDUKUNG = ['hard' => 2, 'soft' => 2];

    /**
     * Validasi input kegiatan[...] dan kembalikan data yang valid.
     *
     * @param  list<int>  $idBolehDipertahankan  id kegiatan lama yang boleh dikirim ulang (resubmit);
     *                                           kegiatan dengan id ini boleh tanpa file bukti baru.
     * @return array<string, array<string, mixed>>
     */
    protected function validasiKegiatan(Request $request, array $idBolehDipertahankan = []): array
    {
        $hardIds = Skill::where('jenis', Skill::HARD)->pluck('id')->all();
        $softIds = Skill::where('jenis', Skill::SOFT)->pluck('id')->all();

        $validator = validator($request->all(), [
            'kegiatan' => ['nullable', 'array', 'max:20'],
            'kegiatan.*.id' => ['nullable', 'integer', Rule::in($idBolehDipertahankan)],
            'kegiatan.*.kategori' => ['required', Rule::enum(KategoriKegiatan::class)],
            'kegiatan.*.nama' => ['required', 'string', 'max:255'],
            'kegiatan.*.penyelenggara' => ['required', 'string', 'max:255'],
            'kegiatan.*.tanggal_mulai' => ['required', 'date'],
            'kegiatan.*.tanggal_selesai' => ['nullable', 'date', 'after_or_equal:kegiatan.*.tanggal_mulai'],
            'kegiatan.*.hard_utama' => ['required', 'integer', Rule::in($hardIds)],
            'kegiatan.*.soft_utama' => ['required', 'integer', Rule::in($softIds)],
            'kegiatan.*.hard_pendukung' => ['nullable', 'array', 'max:'.self::MAKS_PENDUKUNG['hard']],
            'kegiatan.*.hard_pendukung.*' => ['integer', Rule::in($hardIds)],
            'kegiatan.*.soft_pendukung' => ['nullable', 'array', 'max:'.self::MAKS_PENDUKUNG['soft']],
            'kegiatan.*.soft_pendukung.*' => ['integer', Rule::in($softIds)],
            // Wajib untuk kegiatan baru; kegiatan lama boleh memakai file bukti yang sudah ada.
            'kegiatan.*.bukti' => ['required_without:kegiatan.*.id', 'nullable', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'kegiatan.*.*.required' => 'Wajib diisi.',
            'kegiatan.*.id.in' => 'Kegiatan ini tidak bisa diubah.',
            'kegiatan.*.bukti.required_without' => 'Unggah bukti kegiatan (PDF).',
            'kegiatan.*.bukti.mimes' => 'Bukti harus berupa file PDF.',
            'kegiatan.*.bukti.max' => 'Ukuran bukti maksimal 5 MB.',
            'kegiatan.*.bukti.uploaded' => 'File bukti gagal diunggah ke server (kemungkinan melebihi batas ukuran). Coba file yang lebih kecil.',
            'kegiatan.*.tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'kegiatan.*.hard_pendukung.max' => 'Pilih maksimal '.self::MAKS_PENDUKUNG['hard'].' hard skill pendukung.',
            'kegiatan.*.soft_pendukung.max' => 'Pilih maksimal '.self::MAKS_PENDUKUNG['soft'].' soft skill pendukung.',
        ]);

        // Aturan per kegiatan (skill yang sama BOLEH dipakai di kegiatan lain):
        // - skill utama tidak boleh dipilih lagi sebagai skill pendukung
        // - skill pendukung tidak boleh dobel dalam satu kegiatan
        $validator->after(function (Validator $v) use ($request) {
            foreach ((array) $request->input('kegiatan', []) as $key => $k) {
                foreach (['hard', 'soft'] as $jenis) {
                    $pendukung = (array) ($k["{$jenis}_pendukung"] ?? []);
                    if (in_array($k["{$jenis}_utama"] ?? null, $pendukung)) {
                        $v->errors()->add("kegiatan.$key.{$jenis}_pendukung", 'Skill utama tidak boleh dipilih lagi sebagai skill pendukung.');
                    } elseif (count($pendukung) !== count(array_unique($pendukung))) {
                        $v->errors()->add("kegiatan.$key.{$jenis}_pendukung", 'Skill pendukung yang sama dipilih lebih dari sekali.');
                    }
                }
            }
        });

        if ($validator->fails()) {
            // Catat ke storage/logs/laravel.log supaya mudah dilacak (tanpa isi file).
            logger()->info('Validasi kegiatan gagal', ['user' => $request->user()?->id, 'errors' => $validator->errors()->toArray()]);
        }

        return $validator->validate()['kegiatan'] ?? [];
    }

    /**
     * Kolom tabel kegiatan dari satu input yang sudah valid (tanpa file bukti).
     *
     * @param  array<string, mixed>  $k
     * @return array<string, mixed>
     */
    protected function kolomKegiatan(array $k, int $urutan): array
    {
        return [
            'urutan' => $urutan,
            'kategori' => $k['kategori'],
            'nama' => $k['nama'],
            'penyelenggara' => $k['penyelenggara'],
            'tanggal_mulai' => $k['tanggal_mulai'],
            'tanggal_selesai' => $k['tanggal_selesai'] ?? null,
            'hard_skill_utama_id' => $k['hard_utama'],
            'soft_skill_utama_id' => $k['soft_utama'],
            'hard_skill_pendukung' => array_map('intval', $k['hard_pendukung'] ?? []),
            'soft_skill_pendukung' => array_map('intval', $k['soft_pendukung'] ?? []),
        ];
    }
}
