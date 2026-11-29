<?php

namespace Database\Seeders;

use App\Models\MataKuliah;
use App\Models\Peminatan;
use Illuminate\Database\Seeder;

/**
 * Data master peminatan dan mata kuliah wajib per peminatan.
 * Nama dan kode mata kuliah diambil dari prototype Figma.
 *
 * Semester dipakai untuk menonaktifkan otomatis mata kuliah yang belum diambil.
 * TODO: SKS dan semester masih perkiraan, cocokkan dengan kurikulum resmi Prodi.
 *
 * Aman dijalankan berulang kali (pakai updateOrCreate).
 */
class MasterDataSeeder extends Seeder
{
    /**
     * kode => [nama peminatan, [[kode MK, nama MK, sks, semester], ...]]
     */
    private const DATA = [
        'EISD' => ['Enterprise Intelligent System Development', [
            ['PBO', 'Pemrograman Berorientasi Objek', 3, 3],
            ['APSI', 'Analisis dan Perancangan Sistem Informasi', 3, 4],
            ['PAW', 'Pengembangan Aplikasi Web', 3, 4],
            ['PPL', 'Proyek Perangkat Lunak', 3, 5],
        ]],
        'ERP' => ['Enterprise Resource Planning', [
            ['SE', 'Sistem Enterprise', 3, 4],
            ['MRP', 'Manajemen Rantai Pasok', 3, 5],
            ['MSDM', 'Manajemen Sumber Daya Manusia', 3, 5],
            ['SIA', 'Sistem Informasi Akuntansi', 3, 4],
        ]],
        'EDM' => ['Enterprise Data Management', [
            ['ALPRO', 'Algoritma dan Pemrograman', 3, 1],
            ['BD', 'Basis Data', 3, 2],
            ['DM', 'Penambangan Data', 3, 5],
            ['DWBI', 'Data Warehouse dan Business Intelligence', 3, 5],
        ]],
        'SAG' => ['System Architecture and Governance', [
            ['PSI', 'Pengantar Sistem Informasi', 3, 1],
            ['PPB', 'Pemodelan Proses Bisnis', 3, 3],
            ['RPB', 'Rekayasa Proses Bisnis', 3, 4],
            ['TKMTI', 'Tata Kelola dan Manajemen TI', 3, 5],
            ['AE', 'Arsitektur Enterprise', 3, 5],
        ]],
        'EIM' => ['Enterprise Infrastructure Management', [
            ['JARKOM', 'Jaringan Komputer', 3, 3],
            ['SO', 'Sistem Operasi', 3, 2],
            ['KSI', 'Keamanan Sistem Informasi', 3, 5],
        ]],
    ];

    public function run(): void
    {
        $urutanPeminatan = 0;

        foreach (self::DATA as $kode => [$nama, $daftarMataKuliah]) {
            $peminatan = Peminatan::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'urutan' => ++$urutanPeminatan],
            );

            foreach ($daftarMataKuliah as $urutan => [$kodeMk, $namaMk, $sks, $semester]) {
                MataKuliah::updateOrCreate(
                    ['peminatan_id' => $peminatan->id, 'kode' => $kodeMk],
                    ['nama' => $namaMk, 'sks' => $sks, 'semester' => $semester, 'urutan' => $urutan + 1],
                );
            }
        }
    }
}
