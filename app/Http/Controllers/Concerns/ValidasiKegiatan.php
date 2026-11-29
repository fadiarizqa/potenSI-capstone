<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\JenisDokumen;
use App\Enums\JenisKompetensi;
use App\Models\Dokumen;
use App\Models\KategoriKegiatan;
use App\Models\KegiatanNonAkademik;
use App\Models\Kompetensi;
use App\Models\PengajuanProfil;
use App\Models\RubrikSkorKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi + penyimpanan kegiatan non-akademik, dipakai submit Profil Karier dan resubmit.
 *
 * Form memakai 1 skill utama + skill pendukung per jenis. Semuanya disimpan sebagai tag
 * di kegiatan_kompetensi (ERD tidak membedakan utama/pendukung), maks. 3 per jenis
 * (config bobot_potensi.maks_tag_*), jadi pendukung maks. 2.
 */
trait ValidasiKegiatan
{
    /** @return array{hard: int, soft: int} */
    protected function maksPendukung(): array
    {
        return [
            'hard' => (int) config('bobot_potensi.maks_tag_hard_skill') - 1,
            'soft' => (int) config('bobot_potensi.maks_tag_soft_skill') - 1,
        ];
    }

    /** Data form kegiatan untuk view: kategori + rubrik, daftar kompetensi, batas pendukung. @return array<string, mixed> */
    protected function dataFormKegiatan(): array
    {
        $kategori = KategoriKegiatan::terurut();

        return [
            'kategori' => $kategori,
            'rubrikPerKategori' => $kategori->mapWithKeys(fn (KategoriKegiatan $k) => [
                $k->kode_kategori => $k->rubrik->map(fn (RubrikSkorKegiatan $r) => ['id' => $r->skor, 'nama' => "{$r->skor} · {$r->kriteria}"])->values(),
            ]),
            'hardSkill' => Kompetensi::jenis(JenisKompetensi::HardSkill)->get(),
            'softSkill' => Kompetensi::jenis(JenisKompetensi::SoftSkill)->get(),
            'maksPendukung' => $this->maksPendukung(),
        ];
    }

    /**
     * @param  list<int>  $idBolehDipertahankan  id kegiatan lama yang boleh dikirim ulang (resubmit);
     *                                           kegiatan dengan id ini boleh tanpa file bukti baru.
     * @return array<string, array<string, mixed>>
     */
    protected function validasiKegiatan(Request $request, array $idBolehDipertahankan = []): array
    {
        $hard = Kompetensi::where('jenis', JenisKompetensi::HardSkill)->pluck('kode_kompetensi')->all();
        $soft = Kompetensi::where('jenis', JenisKompetensi::SoftSkill)->pluck('kode_kompetensi')->all();
        $maks = $this->maksPendukung();

        $validator = validator($request->all(), [
            'kegiatan' => ['nullable', 'array', 'max:20'],
            'kegiatan.*.id' => ['nullable', 'integer', Rule::in($idBolehDipertahankan)],
            'kegiatan.*.kategori' => ['required', 'string', Rule::exists('kategori_kegiatan', 'kode_kategori')],
            'kegiatan.*.skor' => ['required', 'integer'],
            'kegiatan.*.nama' => ['required', 'string', 'max:100'],
            'kegiatan.*.penyelenggara' => ['required', 'string', 'max:100'],
            'kegiatan.*.tanggal_mulai' => ['required', 'date'],
            'kegiatan.*.tanggal_selesai' => ['nullable', 'date', 'after_or_equal:kegiatan.*.tanggal_mulai'],
            'kegiatan.*.hard_utama' => ['required', 'string', Rule::in($hard)],
            'kegiatan.*.soft_utama' => ['required', 'string', Rule::in($soft)],
            'kegiatan.*.hard_pendukung' => ['nullable', 'array', 'max:'.$maks['hard']],
            'kegiatan.*.hard_pendukung.*' => ['string', Rule::in($hard)],
            'kegiatan.*.soft_pendukung' => ['nullable', 'array', 'max:'.$maks['soft']],
            'kegiatan.*.soft_pendukung.*' => ['string', Rule::in($soft)],
            // Wajib untuk kegiatan baru; kegiatan lama boleh memakai file bukti yang sudah ada.
            'kegiatan.*.bukti' => ['required_without:kegiatan.*.id', 'nullable', ...Dokumen::aturanFile()],
        ], [
            'kegiatan.*.*.required' => 'Wajib diisi.',
            'kegiatan.*.id.in' => 'Kegiatan ini tidak bisa diubah.',
            'kegiatan.*.skor.required' => 'Pilih tingkat/capaian kegiatan.',
            'kegiatan.*.bukti.required_without' => 'Unggah bukti kegiatan ('.Dokumen::labelAturan().').',
            'kegiatan.*.bukti.mimes' => 'Bukti harus berupa file '.strtoupper(implode('/', Dokumen::tipeDiizinkan())).'.',
            'kegiatan.*.bukti.max' => 'Ukuran bukti maksimal '.Dokumen::batasLabel().'.',
            'kegiatan.*.bukti.uploaded' => 'File bukti gagal diunggah ke server (kemungkinan melebihi batas ukuran). Coba file yang lebih kecil.',
            'kegiatan.*.tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'kegiatan.*.hard_pendukung.max' => 'Pilih maksimal '.$maks['hard'].' hard skill pendukung.',
            'kegiatan.*.soft_pendukung.max' => 'Pilih maksimal '.$maks['soft'].' soft skill pendukung.',
        ]);

        $rubrik = DB::table('kategori_kegiatan_skor')->get(['kode_kategori', 'skor'])
            ->map(fn ($r) => "{$r->kode_kategori}:{$r->skor}")->all();

        // Aturan per kegiatan (skill yang sama BOLEH dipakai di kegiatan lain):
        // - skor harus salah satu level rubrik kategori yang dipilih
        // - skill utama tidak boleh dipilih lagi sebagai pendukung, pendukung tidak boleh dobel
        $validator->after(function (Validator $v) use ($request, $rubrik) {
            foreach ((array) $request->input('kegiatan', []) as $key => $k) {
                if (! is_array($k)) {
                    continue;
                }

                if (isset($k['kategori'], $k['skor']) && $k['skor'] !== '' && ! in_array("{$k['kategori']}:{$k['skor']}", $rubrik, true)) {
                    $v->errors()->add("kegiatan.$key.skor", 'Tingkat/capaian tidak sesuai dengan kategori kegiatan.');
                }

                foreach (['hard', 'soft'] as $jenis) {
                    $pendukung = (array) ($k["{$jenis}_pendukung"] ?? []);
                    if (in_array($k["{$jenis}_utama"] ?? null, $pendukung, true)) {
                        $v->errors()->add("kegiatan.$key.{$jenis}_pendukung", 'Skill utama tidak boleh dipilih lagi sebagai skill pendukung.');
                    } elseif (count($pendukung) !== count(array_unique($pendukung))) {
                        $v->errors()->add("kegiatan.$key.{$jenis}_pendukung", 'Skill pendukung yang sama dipilih lebih dari sekali.');
                    }
                }
            }
        });

        if ($validator->fails()) {
            // Catat ke storage/logs/laravel.log supaya mudah dilacak (tanpa isi file).
            logger()->info('Validasi kegiatan gagal', ['user' => $request->user()?->id_user, 'errors' => $validator->errors()->toArray()]);
        }

        return $validator->validate()['kegiatan'] ?? [];
    }

    /**
     * Buat atau perbarui satu kegiatan + tag kompetensi + dokumen bukti.
     *
     * @param  array<string, mixed>  $k  input yang sudah valid
     * @param  list<string>  $fileBaru  path file baru (untuk dibersihkan kalau transaksi gagal)
     * @param  list<string>  $fileLama  path file lama yang dihapus setelah berhasil
     */
    protected function simpanKegiatan(PengajuanProfil $pengajuan, array $k, array &$fileBaru, array &$fileLama): KegiatanNonAkademik
    {
        $kolom = [
            'kode_kategori' => $k['kategori'],
            'skor' => (int) $k['skor'],
            'nama_kegiatan' => $k['nama'],
            'penyelenggara' => $k['penyelenggara'],
            'tanggal_mulai' => $k['tanggal_mulai'],
            'tanggal_selesai' => $k['tanggal_selesai'] ?? null,
        ];

        if (! empty($k['id'])) {
            $kegiatan = $pengajuan->kegiatan()->findOrFail($k['id']);
            $kegiatan->update($kolom);
        } else {
            $kegiatan = $pengajuan->kegiatan()->create($kolom);
        }

        $kegiatan->selectHardSkills([$k['hard_utama'], ...($k['hard_pendukung'] ?? [])]);
        $kegiatan->selectSoftSkills([$k['soft_utama'], ...($k['soft_pendukung'] ?? [])]);

        if ($file = $k['bukti'] ?? null) {
            $bukti = Dokumen::upload($file, "pengajuan/{$pengajuan->id_pengajuan}/bukti");
            $fileBaru[] = $bukti['path_file'];

            if ($lama = $kegiatan->dokumen) {
                $fileLama[] = $lama->path_file;
                $lama->update($bukti);
            } else {
                $kegiatan->dokumen()->create($bukti + ['id_pengajuan' => $pengajuan->id_pengajuan, 'jenis_dokumen' => JenisDokumen::BuktiKegiatan]);
            }
        }

        return $kegiatan;
    }

    /**
     * Nilai awal form untuk kegiatan yang sudah ada. Tag pertama tiap jenis ditampilkan
     * sebagai skill utama, sisanya pendukung.
     *
     * @return array<string, mixed>
     */
    protected function isianKegiatan(KegiatanNonAkademik $k): array
    {
        $hard = $k->getHardSkills()->pluck('kode_kompetensi')->all();
        $soft = $k->getSoftSkills()->pluck('kode_kompetensi')->all();

        return [
            'id' => $k->id_kegiatan,
            'kategori' => $k->kode_kategori,
            'skor' => $k->skor,
            'nama' => $k->nama_kegiatan,
            'penyelenggara' => $k->penyelenggara,
            'tanggal_mulai' => $k->tanggal_mulai?->toDateString(),
            'tanggal_selesai' => $k->tanggal_selesai?->toDateString(),
            'hard_utama' => $hard[0] ?? null,
            'soft_utama' => $soft[0] ?? null,
            'hard_pendukung' => array_slice($hard, 1),
            'soft_pendukung' => array_slice($soft, 1),
        ];
    }
}
