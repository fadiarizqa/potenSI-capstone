<?php

namespace App\Support;

use App\Enums\KategoriKegiatan;
use App\Models\Kegiatan;

/**
 * ===================================================================
 *  RUMUS SKOR KEGIATAN NON-AKADEMIK  ← ubah rumusnya di file ini
 * ===================================================================
 *
 * Tabel bobot (skor maks. per kegiatan & batas per kompetensi) ada di
 * App\Enums\KategoriKegiatan. File ini yang menghitung skornya.
 *
 * Rincian per tingkat yang perlu diterapkan:
 *   Magang      : 5 = ≥ 3 bulan dan relevan · 4 = < 3 bulan dan relevan
 *   Sertifikasi : 4 = profesional (AWS SAA, CISA, ISTQB CTFL) · 3 = fundamental (AWS CCP) · 2 = sertifikat course
 *   Lomba       : 3 = juara nasional/internasional · 2 = juara regional atau finalis nasional · 1 = peserta
 *   Pelatihan   : 2 = ≥ 40 jam dengan proyek/ujian · 1 = < 40 jam
 *   Seminar     : 1 per kegiatan
 *
 * SEMENTARA: setiap kegiatan diberi skor maksimal kategorinya, karena form belum
 * menanyakan tingkat/capaian (kolom `tingkat` di tabel kegiatan sudah disiapkan).
 *
 * PENTING: kalau rumus skorPerKegiatan() diubah, sesuaikan juga hitungan live di
 * resources/js/app.js (bagian "Tabel Perhitungan Bobot Skor") supaya angka di form sama.
 */
class SkorKegiatan
{
    /**
     * Skor satu kegiatan.
     *
     * @param  array{tanggal_mulai?: string|null, tanggal_selesai?: string|null, tingkat?: string|null}  $kegiatan
     */
    public static function skorPerKegiatan(KategoriKegiatan $kategori, array $kegiatan = []): int
    {
        // TODO (rumus): pakai $kegiatan['tingkat'] / durasi dari tanggal untuk menentukan skor sesuai tabel di atas.
        return $kategori->skorMaksPerKegiatan();
    }

    /**
     * Ringkasan untuk tabel "Perhitungan Bobot Skor yang Didapatkan":
     * total skor per kategori, dibatasi batas per kompetensi.
     *
     * @param  iterable<array{kategori: string}>  $daftarKegiatan
     * @return array<string, array{label: string, skor: int, maks: int}>
     */
    public static function ringkasanPerKategori(iterable $daftarKegiatan): array
    {
        $hasil = [];
        foreach (KategoriKegiatan::cases() as $kategori) {
            $hasil[$kategori->value] = ['label' => $kategori->label(), 'skor' => 0, 'maks' => $kategori->batasPerKompetensi()];
        }

        foreach ($daftarKegiatan as $kegiatan) {
            $kategori = KategoriKegiatan::tryFrom($kegiatan['kategori'] ?? '');
            if ($kategori) {
                $hasil[$kategori->value]['skor'] += self::skorPerKegiatan($kategori, $kegiatan);
            }
        }

        foreach ($hasil as &$baris) {
            $baris['skor'] = min($baris['skor'], $baris['maks']);
        }

        return $hasil;
    }

    /**
     * Skor tiap skill (kompetensi) dari daftar kegiatan, untuk radar profil talenta mahasiswa.
     *
     * SEMENTARA: hanya skill UTAMA yang mendapat skor (skill pendukung belum dihitung).
     * Per kategori, total skor satu skill dibatasi "batas per kompetensi" kategori itu,
     * lalu dijumlahkan antarkategori. Skor maksimal satu skill = skorMaksPerSkill().
     *
     * TODO (rumus): putuskan bobot skill pendukung (mis. setengah skor) dan peran nilai mata kuliah.
     *
     * @param  iterable<Kegiatan>  $daftarKegiatan
     * @param  'hard'|'soft'  $jenis
     * @return array<int, int> skill_id => skor
     */
    public static function skorPerSkill(iterable $daftarKegiatan, string $jenis): array
    {
        $perKategori = []; // [kategori][skill_id] => skor

        foreach ($daftarKegiatan as $kegiatan) {
            $skillId = $jenis === 'hard' ? $kegiatan->hard_skill_utama_id : $kegiatan->soft_skill_utama_id;
            $kategori = $kegiatan->kategori;
            $perKategori[$kategori->value][$skillId] = ($perKategori[$kategori->value][$skillId] ?? 0)
                + self::skorPerKegiatan($kategori, [
                    'tanggal_mulai' => $kegiatan->tanggal_mulai?->toDateString(),
                    'tanggal_selesai' => $kegiatan->tanggal_selesai?->toDateString(),
                    'tingkat' => $kegiatan->tingkat,
                ]);
        }

        $hasil = [];
        foreach ($perKategori as $kategori => $skill) {
            $batas = KategoriKegiatan::from($kategori)->batasPerKompetensi();
            foreach ($skill as $id => $skor) {
                $hasil[$id] = ($hasil[$id] ?? 0) + min($skor, $batas);
            }
        }
        arsort($hasil);

        return $hasil;
    }

    /** Skor tertinggi yang mungkin untuk satu skill (jumlah batas per kompetensi semua kategori). */
    public static function skorMaksPerSkill(): int
    {
        return array_sum(array_map(fn (KategoriKegiatan $k) => $k->batasPerKompetensi(), KategoriKegiatan::cases()));
    }
}
