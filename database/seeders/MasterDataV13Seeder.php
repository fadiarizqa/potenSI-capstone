<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Memperbarui master data ke Master Data v1.3 (database/master_data_v1.3.json = salinan
 * docs/PotenSI_Seed_Master_Data.json). Aman dijalankan ulang dan aman untuk database yang
 * sudah berisi pengajuan: hanya tabel master yang diubah. Profil talenta yang sudah ada
 * dihitung ulang terpisah dengan `php artisan potensi:hitung-ulang`.
 */
class MasterDataV13Seeder extends Seeder
{
    public const KETERANGAN_PARAMETER = 'Master Data v1.3 (15 Des 2026): alpha 0,6; beta 0,6; ambang kelayakan 0,5 (disahkan Kaprodi)';

    /** Kode singkat seed → kode_mk resmi Kurikulum 2024 (CLAUDE.md bagian 3). */
    public const KODE_MK = [
        'MK-APSI' => 'BBK2AAB3', 'MK-PBO' => 'BBK1JAB3', 'MK-WAD' => 'BBK2DAB3', 'MK-PPL' => 'BBK3EAB3',
        'MK-ALPRO' => 'BBK1AAB4', 'MK-BD' => 'BBK1LAB3', 'MK-DM' => 'BBK2LAB3', 'MK-DWBI' => 'BBK3BAB3',
        'MK-PSI' => 'BBK1DAB3', 'MK-PPB' => 'BBK2CAB3', 'MK-RPB' => 'BBK2NAB3', 'MK-TK' => 'BBK3IAB3', 'MK-EAR' => 'BBK3AAB3',
        'MK-JK' => 'BBK1GAB3', 'MK-SO' => 'BBK2FAB3', 'MK-KSI' => 'BBK2IAB3',
        'MK-SE' => 'BBK1EAB3', 'MK-SCM' => 'BBK1IAB3', 'MK-HR' => 'BBK2KAB3', 'MK-AC' => 'BBK3FAB3',
    ];

    private const JENIS_SUMBER = ['✅' => 'RESMI', '🔵' => 'PLATFORM', '🟡' => 'AGREGATOR'];

    private const BULAN = ['Jan' => 1, 'Feb' => 2, 'Mar' => 3, 'Apr' => 4, 'Mei' => 5, 'Jun' => 6,
        'Jul' => 7, 'Agu' => 8, 'Sep' => 9, 'Okt' => 10, 'Nov' => 11, 'Des' => 12];

    public static function seed(): array
    {
        $path = database_path('master_data_v1.3.json');
        if (! is_file($path)) {
            throw new RuntimeException("File master data v1.3 tidak ditemukan: {$path}");
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    public function run(): void
    {
        $seed = self::seed();

        DB::transaction(function () use ($seed) {
            foreach ($seed['peminatan'] as $p) {
                DB::table('peminatan')->where('kode_peminatan', $p['kode'])->update(['nama_peminatan' => $p['nama']]);
            }

            $idJob = $this->jobProfile($seed['job_role']);
            $this->mataKuliah();

            foreach ($seed['kompetensi'] as $k) {
                DB::table('kompetensi')->where('kode_kompetensi', $k['kode'])->update(['nama_kompetensi' => $k['nama']]);
            }

            DB::table('job_role_kompetensi')->delete();
            DB::table('job_role_kompetensi')->insert(array_map(fn (array $r) => [
                'id_job_profile' => $idJob[$r['job_role']],
                'kode_kompetensi' => $r['kompetensi'],
                'frekuensi' => $r['frekuensi'],
                'bobot' => $r['bobot'],
            ], $seed['job_role_kompetensi']));

            self::isiPemetaan($seed);

            DB::table('kategori_kegiatan_skor')->updateOrInsert(
                ['kode_kategori' => 'MAGANG', 'skor' => 2], ['kriteria' => 'Tidak relevan (tidak ada hard skill yang disetujui)'],
            );

            $this->lowongan($seed['lowongan'], $idJob);
            $this->parameter($seed['parameter']);
        });
    }

    public static function isiPemetaan(?array $seed = null): void
    {
        $seed ??= self::seed();

        DB::table('pemetaan_kompetensi')->delete();
        DB::table('pemetaan_kompetensi')->insert(array_map(fn (array $r) => [
            'kode_mk' => self::KODE_MK[$r['mk']],
            'kode_kompetensi' => $r['kompetensi'],
            'kategori' => strtoupper($r['kategori']),
            'bobot' => $r['f'],
        ], $seed['mk_kompetensi']));
    }

    /** @return array<string,int> kode job role → id_job_profile */
    private function jobProfile(array $jobRole): array
    {
        $ada = DB::table('job_profile')->orderBy('id_job_profile')->get();
        if ($ada->count() !== count($jobRole)) {
            throw new RuntimeException('Jumlah job_profile di database tidak sama dengan seed v1.3.');
        }

        $hasil = [];
        foreach (array_values($jobRole) as $i => $j) {
            $baris = $ada[$i];
            if ($baris->kode_peminatan !== $j['peminatan']) {
                throw new RuntimeException("Urutan job_profile id {$baris->id_job_profile} tidak cocok dengan seed ({$j['kode']}).");
            }
            DB::table('job_profile')->where('id_job_profile', $baris->id_job_profile)
                ->update(['kode_job_profile' => $j['kode'], 'nama_job_profile' => $j['nama']]);
            $hasil[$j['kode']] = (int) $baris->id_job_profile;
        }

        return $hasil;
    }

    private function mataKuliah(): void
    {
        foreach (self::KODE_MK as $singkat => $kodeMk) {
            if (DB::table('mata_kuliah')->where('kode_mk', $kodeMk)->update(['kode_singkat' => $singkat]) === 0
                && ! DB::table('mata_kuliah')->where('kode_mk', $kodeMk)->exists()) {
                throw new RuntimeException("Mata kuliah {$kodeMk} ({$singkat}) tidak ada di database.");
            }
        }
    }

    private function lowongan(array $lowongan, array $idJob): void
    {
        DB::table('lowongan_kompetensi')->delete();
        DB::table('lowongan_referensi')->delete();

        foreach ($lowongan as $l) {
            $id = DB::table('lowongan_referensi')->insertGetId([
                'id_job_profile' => $idJob[$l['job_role']],
                'posisi' => $l['posisi'],
                'tanggal_diambil' => self::tanggal($l['diambil']),
                'link_sumber' => $l['link'],
                'jenis_sumber' => self::JENIS_SUMBER[$l['jenis_sumber']] ?? throw new RuntimeException("Jenis sumber tidak dikenal: {$l['jenis_sumber']}"),
            ]);

            DB::table('lowongan_kompetensi')->insert(array_map(
                fn (string $kode, int $sifat) => ['id_lowongan' => $id, 'kode_kompetensi' => $kode, 'nilai_sifat' => $sifat],
                array_keys($l['kode']), array_values($l['kode']),
            ));
        }
    }

    private function parameter(array $p): void
    {
        $nilai = [
            'alpha' => $p['alpha'],
            'beta' => $p['beta'],
            'ambang_kelayakan' => $p['ambang_kelayakan'],
            'ambang_kuat' => $p['ambang_kuat'],
            'ambang_terpenuhi' => $p['ambang_terpenuhi'],
            'pembagi_t' => $p['T_pembagi_N'],
            'f_tag_pendukung' => $p['f_tag']['pendukung'],
        ];

        $id = DB::table('parameter_perhitungan')->where('keterangan', self::KETERANGAN_PARAMETER)->value('id_parameter')
            ?? DB::table('parameter_perhitungan')->insertGetId($nilai + ['is_active' => false, 'keterangan' => self::KETERANGAN_PARAMETER]);

        DB::table('parameter_perhitungan')->update(['is_active' => false]);
        DB::table('parameter_perhitungan')->where('id_parameter', $id)->update(['is_active' => true]);
    }

    public static function tanggal(string $teks): ?string
    {
        if (! preg_match('/^(\d{1,2}) (\p{L}{3}) (\d{4})$/u', trim($teks), $m) || ! isset(self::BULAN[$m[2]])) {
            return null;
        }

        return CarbonImmutable::create((int) $m[3], self::BULAN[$m[2]], (int) $m[1])->toDateString();
    }
}
