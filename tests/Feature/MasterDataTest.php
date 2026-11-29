<?php

namespace Tests\Feature;

use App\Models\KategoriKegiatan;
use App\Models\ParameterPerhitungan;
use App\Models\ProfilTalenta;
use App\Support\Perhitungan;
use Database\Seeders\PemetaanKompetensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Tes wajib master data (CLAUDE.md bagian 7). */
class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_jumlah_master_data(): void
    {
        $this->assertSame(5, DB::table('peminatan')->count());
        $this->assertSame(15, DB::table('job_profile')->count());
        $this->assertSame(20, DB::table('mata_kuliah')->count());
        $this->assertSame(38, DB::table('kompetensi')->where('jenis', 'HARD_SKILL')->count());
        $this->assertSame(13, DB::table('kompetensi')->where('jenis', 'SOFT_SKILL')->count());
    }

    public function test_sigma_w_per_job_role_per_jenis_tepat_satu(): void
    {
        $frekuensi = ProfilTalenta::frekuensiJobRole();
        $this->assertCount(15, $frekuensi);

        foreach ($frekuensi as $idJob => $perJenis) {
            foreach ([Perhitungan::HARD_SKILL, Perhitungan::SOFT_SKILL] as $jenis) {
                $this->assertArrayHasKey($jenis, $perJenis, "Job {$idJob} tidak punya {$jenis}");
                $this->assertEqualsWithDelta(1.0, array_sum(Perhitungan::bobot($perJenis[$jenis])), 1e-9, "Job {$idJob} {$jenis}");
            }
        }
    }

    public function test_sigma_kolom_bobot_empat_desimal_meleset_maks_0_0006(): void
    {
        $baris = DB::table('job_role_kompetensi')
            ->join('kompetensi', 'kompetensi.kode_kompetensi', '=', 'job_role_kompetensi.kode_kompetensi')
            ->selectRaw('id_job_profile, jenis, sum(bobot) as total')
            ->groupBy('id_job_profile', 'jenis')->get();

        $this->assertCount(30, $baris);
        foreach ($baris as $b) {
            $this->assertLessThanOrEqual(0.0006, abs($b->total - 1), "Job {$b->id_job_profile} {$b->jenis}");
        }
    }

    public function test_semua_kode_job_role_kompetensi_ada_di_kompetensi(): void
    {
        $yatim = DB::table('job_role_kompetensi')
            ->leftJoin('kompetensi', 'kompetensi.kode_kompetensi', '=', 'job_role_kompetensi.kode_kompetensi')
            ->whereNull('kompetensi.kode_kompetensi')->count();

        $this->assertSame(0, $yatim);
    }

    public function test_pemetaan_kompetensi_119_baris_untuk_20_mk(): void
    {
        $this->assertSame(119, DB::table('pemetaan_kompetensi')->count());
        $this->assertSame(20, DB::table('pemetaan_kompetensi')->distinct()->count('kode_mk'));

        $mkTanpaPemetaan = DB::table('mata_kuliah')
            ->leftJoin('pemetaan_kompetensi', 'pemetaan_kompetensi.kode_mk', '=', 'mata_kuliah.kode_mk')
            ->whereNull('pemetaan_kompetensi.kode_mk')->pluck('mata_kuliah.kode_mk');
        $this->assertCount(0, $mkTanpaPemetaan, 'MK tanpa pemetaan: '.$mkTanpaPemetaan->implode(', '));
    }

    public function test_semua_kode_pemetaan_kompetensi_ada_di_master(): void
    {
        $kompetensiYatim = DB::table('pemetaan_kompetensi')
            ->leftJoin('kompetensi', 'kompetensi.kode_kompetensi', '=', 'pemetaan_kompetensi.kode_kompetensi')
            ->whereNull('kompetensi.kode_kompetensi')->count();
        $mkYatim = DB::table('pemetaan_kompetensi')
            ->leftJoin('mata_kuliah', 'mata_kuliah.kode_mk', '=', 'pemetaan_kompetensi.kode_mk')
            ->whereNull('mata_kuliah.kode_mk')->count();

        $this->assertSame(0, $kompetensiYatim);
        $this->assertSame(0, $mkYatim);
    }

    public function test_bobot_pemetaan_hs_utama_1_pendukung_0_5_ss_0_5(): void
    {
        $baris = DB::table('pemetaan_kompetensi')
            ->join('kompetensi', 'kompetensi.kode_kompetensi', '=', 'pemetaan_kompetensi.kode_kompetensi')
            ->get(['pemetaan_kompetensi.kode_mk', 'pemetaan_kompetensi.kode_kompetensi', 'jenis', 'bobot']);

        foreach ($baris as $b) {
            $izin = $b->jenis === Perhitungan::HARD_SKILL ? [1.0, 0.5] : [0.5];
            $this->assertContains((float) $b->bobot, $izin, "{$b->kode_mk} {$b->kode_kompetensi}");
        }
    }

    public function test_seeder_pemetaan_aman_diulang_dan_sama_dengan_master_data(): void
    {
        $ambil = fn () => DB::table('pemetaan_kompetensi')->orderBy('kode_mk')->orderBy('kode_kompetensi')
            ->get()->map(fn ($b) => [$b->kode_mk, $b->kode_kompetensi, (float) $b->bobot])->all();
        $dariMasterData = $ambil();

        $this->seed(PemetaanKompetensiSeeder::class);
        $this->seed(PemetaanKompetensiSeeder::class);

        $this->assertSame($dariMasterData, $ambil());
    }

    public function test_frekuensi_database_sama_dengan_file_bobot(): void
    {
        $config = config('bobot_potensi.frekuensi');
        $db = ProfilTalenta::frekuensiJobRole();

        foreach ($config as $idJob => $perJenis) {
            foreach ($perJenis as $jenis => $f) {
                ksort($f);
                $dariDb = $db[$idJob][$jenis] ?? [];
                ksort($dariDb);
                $this->assertSame($f, $dariDb, "Job {$idJob} {$jenis}");
            }
        }
        $this->assertSame(array_keys($config), array_keys($db));
    }

    public function test_kategori_kegiatan_dan_rubrik_sama_dengan_file_bobot(): void
    {
        foreach (config('bobot_potensi.kategori_kegiatan') as $kode => $k) {
            $kategori = KategoriKegiatan::with('rubrik')->findOrFail($kode);
            $this->assertSame($k['urutan'], $kategori->urutan);
            $this->assertSame($k['skor_maks'], $kategori->skor_maks);
            $this->assertSame($k['batas_per_kompetensi'], $kategori->batas_per_kompetensi);
            $this->assertEqualsCanonicalizing(array_keys($k['rubrik']), $kategori->rubrik->pluck('skor')->all());
        }
    }

    public function test_tepat_satu_parameter_aktif_dengan_nilai_default(): void
    {
        $aktif = ParameterPerhitungan::aktif();

        $this->assertEqualsWithDelta(config('bobot_potensi.beta'), $aktif->beta, 1e-9);
        $this->assertEqualsWithDelta(config('bobot_potensi.ambang_kelayakan'), $aktif->ambang_kelayakan, 1e-9);
    }

    public function test_mengaktifkan_parameter_baru_menonaktifkan_yang_lama(): void
    {
        $baru = ParameterPerhitungan::create(['beta' => 0.7, 'ambang_kelayakan' => 0.5, 'keterangan' => 'uji']);
        $baru->aktifkan();

        $this->assertSame($baru->id_parameter, ParameterPerhitungan::aktif()->id_parameter);
        $this->assertSame(1, ParameterPerhitungan::where('is_active', true)->count());

        // Mengaktifkan kembali baris lama (yang di memori masih is_active = true) tetap menyimpan ke DB.
        $lama = ParameterPerhitungan::findOrFail(1);
        $lama->aktifkan();
        $baru->aktifkan();
        $this->assertSame($baru->id_parameter, ParameterPerhitungan::aktif()->id_parameter);
        $this->assertSame(1, ParameterPerhitungan::where('is_active', true)->count());
    }

    public function test_konversi_indeks_mencakup_semua_pilihan_indeks(): void
    {
        $this->assertEqualsCanonicalizing(config('potensi.daftar_indeks'), array_keys(config('bobot_potensi.konversi_indeks')));
    }
}
