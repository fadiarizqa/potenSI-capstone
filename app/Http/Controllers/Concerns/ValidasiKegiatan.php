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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidasiKegiatan
{
    protected function maksPendukung(): array
    {
        return [
            'hard' => (int) config('bobot_potensi.maks_tag_hard_skill') - 1,
            'soft' => (int) config('bobot_potensi.maks_tag_soft_skill') - 1,
        ];
    }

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
            'kegiatan.*.tanggal_mulai' => ['required', 'date', 'before_or_equal:today'],
            'kegiatan.*.tanggal_selesai' => ['nullable', 'date', 'after_or_equal:kegiatan.*.tanggal_mulai'],
            'kegiatan.*.hard_utama' => ['required', 'string', Rule::in($hard)],
            'kegiatan.*.soft_utama' => ['required', 'string', Rule::in($soft)],
            'kegiatan.*.hard_pendukung' => ['nullable', 'array', 'max:'.$maks['hard']],
            'kegiatan.*.hard_pendukung.*' => ['string', Rule::in($hard)],
            'kegiatan.*.soft_pendukung' => ['nullable', 'array', 'max:'.$maks['soft']],
            'kegiatan.*.soft_pendukung.*' => ['string', Rule::in($soft)],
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
            'kegiatan.*.tanggal_mulai.before_or_equal' => 'Tanggal mulai tidak boleh setelah hari ini.',
            'kegiatan.*.hard_pendukung.max' => 'Pilih maksimal '.$maks['hard'].' hard skill pendukung.',
            'kegiatan.*.soft_pendukung.max' => 'Pilih maksimal '.$maks['soft'].' soft skill pendukung.',
        ]);

        $rubrik = DB::table('kategori_kegiatan_skor')->get(['kode_kategori', 'skor'])
            ->map(fn ($r) => "{$r->kode_kategori}:{$r->skor}")->all();

        $validator->after(function (Validator $v) use ($request, $rubrik) {
            foreach ((array) $request->input('kegiatan', []) as $key => $k) {
                if (! is_array($k)) {
                    continue;
                }

                if (isset($k['kategori'], $k['skor']) && $k['skor'] !== '' && ! in_array("{$k['kategori']}:{$k['skor']}", $rubrik, true)) {
                    $v->errors()->add("kegiatan.$key.skor", 'Tingkat/capaian tidak sesuai dengan kategori kegiatan.');
                }

                $this->cekDurasiMagang($v, $key, $k);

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
            logger()->info('Validasi kegiatan gagal', ['user' => $request->user()?->id_user, 'errors' => $validator->errors()->toArray()]);
        }

        return $validator->validate()['kegiatan'] ?? [];
    }

    /**
     * Skor rubrik MAGANG bergantung durasi, jadi pilihan tingkat/capaian harus cocok dengan tanggalnya.
     * Durasi terpenuhi kalau tanggal selesai >= tanggal mulai + bulan_minimal (bulan kalender).
     */
    private function cekDurasiMagang(Validator $v, int|string $key, array $k): void
    {
        $aturan = config('potensi.durasi_magang');
        $skor = (int) ($k['skor'] ?? 0);
        $berlaku = [(int) $aturan['skor_minimal_terpenuhi'], (int) $aturan['skor_belum_terpenuhi']];

        if (($k['kategori'] ?? null) !== $aturan['kategori'] || ! in_array($skor, $berlaku, true) || empty($k['tanggal_mulai'])) {
            return;
        }

        if (empty($k['tanggal_selesai'])) {
            $v->errors()->add("kegiatan.$key.tanggal_selesai", 'Isi tanggal selesai magang supaya durasinya bisa dicek.');

            return;
        }

        try {
            $mulai = Carbon::parse($k['tanggal_mulai'])->startOfDay();
            $selesai = Carbon::parse($k['tanggal_selesai'])->startOfDay();
        } catch (\Throwable) {
            return;
        }

        if ($selesai->lt($mulai)) {
            return;
        }

        $bulan = (int) $aturan['bulan_minimal'];
        $terpenuhi = $selesai->gte($mulai->copy()->addMonthsNoOverflow($bulan));
        $durasi = self::labelDurasi($mulai, $selesai);

        if ($skor === (int) $aturan['skor_minimal_terpenuhi'] && ! $terpenuhi) {
            $v->errors()->add("kegiatan.$key.skor", "Durasi magang {$durasi}, kurang dari {$bulan} bulan. Pilih tingkat \"< {$bulan} bulan\" atau periksa tanggalnya.");
        } elseif ($skor === (int) $aturan['skor_belum_terpenuhi'] && $terpenuhi) {
            $v->errors()->add("kegiatan.$key.skor", "Durasi magang {$durasi}, sudah {$bulan} bulan atau lebih. Pilih tingkat \">= {$bulan} bulan\" atau periksa tanggalnya.");
        }
    }

    public static function labelDurasi(Carbon $mulai, Carbon $selesai): string
    {
        $selisih = $mulai->diff($selesai);
        $bulan = $selisih->y * 12 + $selisih->m;

        return trim(($bulan ? "{$bulan} bulan " : '').($selisih->d ? "{$selisih->d} hari" : '')) ?: '0 hari';
    }

    protected function simpanKegiatan(PengajuanProfil $pengajuan, array $k, array &$fileBaru, array &$fileLama): KegiatanNonAkademik
    {
        $kolom = [
            'kode_kategori' => $k['kategori'],
            'skor' => (int) $k['skor'],
            'nama_kegiatan' => $k['nama'],
            'penyelenggara' => $k['penyelenggara'],
            'tanggal_mulai' => $k['tanggal_mulai'],
            'tanggal_selesai' => $k['tanggal_selesai'] ?? null,
            // Diisi atau diubah mahasiswa = menunggu keputusan Prodi lagi.
            'status_verifikasi' => KegiatanNonAkademik::MENUNGGU,
            'relevan' => null,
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
