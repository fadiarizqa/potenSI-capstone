<?php

namespace Tests\Feature;

use App\Models\KategoriKegiatan;
use App\Models\ParameterPerhitungan;
use App\Models\ProfilTalenta;
use App\Support\Perhitungan;
use Database\Seeders\MasterDataV13Seeder;
use Database\Seeders\PemetaanKompetensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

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

    public function test_pemetaan_kompetensi_131_baris_untuk_20_mk(): void
    {
        $this->assertSame(131, DB::table('pemetaan_kompetensi')->count());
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

    public function test_bobot_pemetaan_sesuai_kategori_utama_1_pendukung_0_5_soft_0_5(): void
    {
        $baris = DB::table('pemetaan_kompetensi')
            ->join('kompetensi', 'kompetensi.kode_kompetensi', '=', 'pemetaan_kompetensi.kode_kompetensi')
            ->get(['pemetaan_kompetensi.kode_mk', 'pemetaan_kompetensi.kode_kompetensi', 'jenis', 'kategori', 'bobot']);

        $f = ['UTAMA' => 1.0, 'PENDUKUNG' => 0.5, 'SOFT' => 0.5];
        foreach ($baris as $b) {
            $this->assertSame($f[$b->kategori], (float) $b->bobot, "{$b->kode_mk} {$b->kode_kompetensi}");
            $this->assertSame($b->kategori === 'SOFT', $b->jenis === Perhitungan::SOFT_SKILL, "{$b->kode_mk} {$b->kode_kompetensi} kategori vs jenis");
        }
    }

    public function test_master_data_sama_dengan_seed_json_v13(): void
    {
        $seed = MasterDataV13Seeder::seed();

        $this->assertSame(
            collect($seed['job_role'])->map(fn ($j) => [$j['kode'], $j['peminatan'], $j['nama']])->all(),
            DB::table('job_profile')->orderBy('id_job_profile')->get()->map(fn ($j) => [$j->kode_job_profile, $j->kode_peminatan, $j->nama_job_profile])->all(),
        );
        foreach (MasterDataV13Seeder::KODE_MK as $singkat => $kode) {
            $this->assertSame($kode, DB::table('mata_kuliah')->where('kode_singkat', $singkat)->value('kode_mk'), $singkat);
        }
        $this->assertSame('Enterprise Intelligent and Systems Development', DB::table('peminatan')->where('kode_peminatan', 'EISD')->value('nama_peminatan'));
        $this->assertSame(4, (int) DB::table('mata_kuliah')->where('kode_singkat', 'MK-ALPRO')->value('sks'));

        $idJob = DB::table('job_profile')->pluck('id_job_profile', 'kode_job_profile');
        $jrk = DB::table('job_role_kompetensi')->get()->mapWithKeys(fn ($r) => ["{$r->id_job_profile}|{$r->kode_kompetensi}" => [(int) $r->frekuensi, (float) $r->bobot]]);
        $this->assertCount(302, $jrk);
        foreach ($seed['job_role_kompetensi'] as $r) {
            $this->assertSame([$r['frekuensi'], (float) $r['bobot']], $jrk[$idJob[$r['job_role']].'|'.$r['kompetensi']] ?? null, "{$r['job_role']} {$r['kompetensi']}");
        }

        $this->assertSame(45, DB::table('lowongan_referensi')->count());
        $this->assertSame(array_sum(array_map(fn ($l) => count($l['kode']), $seed['lowongan'])), DB::table('lowongan_kompetensi')->count());
        $this->assertSame(['AGREGATOR' => 9, 'PLATFORM' => 12, 'RESMI' => 24],
            DB::table('lowongan_referensi')->selectRaw('jenis_sumber, count(*) as n')->groupBy('jenis_sumber')->pluck('n', 'jenis_sumber')->map(fn ($n) => (int) $n)->sortKeys()->all());
    }

    public function test_seeder_v13_aman_diulang(): void
    {
        $ambil = fn () => [
            DB::table('job_role_kompetensi')->count(), DB::table('pemetaan_kompetensi')->count(),
            DB::table('lowongan_referensi')->count(), DB::table('parameter_perhitungan')->count(), ParameterPerhitungan::aktif()->id_parameter,
        ];
        $awal = $ambil();

        $this->seed(MasterDataV13Seeder::class);

        $this->assertSame($awal, $ambil());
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

    public function test_tepat_satu_parameter_aktif_dengan_nilai_v13(): void
    {
        $aktif = ParameterPerhitungan::aktif();

        foreach (['alpha', 'beta', 'ambang_kelayakan', 'ambang_kuat', 'ambang_terpenuhi'] as $kolom) {
            $this->assertEqualsWithDelta(config("bobot_potensi.{$kolom}"), $aktif->{$kolom}, 1e-9, $kolom);
        }
        $this->assertSame(config('bobot_potensi.pembagi_skor_kegiatan'), $aktif->pembagi_t);
        $this->assertSame(config('bobot_potensi.f_tag'), $aktif->fTag());
        $this->assertSame(MasterDataV13Seeder::KETERANGAN_PARAMETER, $aktif->keterangan);

        $lama = ParameterPerhitungan::findOrFail(1);
        $this->assertFalse($lama->is_active, 'parameter lama tetap ada untuk jejak');
        $this->assertEqualsWithDelta(0.5, $lama->alpha, 1e-9);
    }

    public function test_mengaktifkan_parameter_baru_menonaktifkan_yang_lama(): void
    {
        $baru = ParameterPerhitungan::create(['beta' => 0.7, 'ambang_kelayakan' => 0.5, 'keterangan' => 'uji']);
        $baru->aktifkan();

        $this->assertSame($baru->id_parameter, ParameterPerhitungan::aktif()->id_parameter);
        $this->assertSame(1, ParameterPerhitungan::where('is_active', true)->count());

        $lama = ParameterPerhitungan::where('id_parameter', '!=', $baru->id_parameter)->firstOrFail();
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
