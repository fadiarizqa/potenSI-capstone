<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Golden test (CLAUDE.md bagian 7): 1–2 mahasiswa dummy yang V_hard, V_soft, V, peringkat,
 * dan kelayakannya dihitung MANUAL di Excel oleh tim. Hasil kode harus sama sampai 3 desimal.
 *
 * Cara mengisi:
 *   1. Tentukan kegiatan dummy (kategori, skor rubrik, tag kompetensi) dan nilai MK.
 *   2. Hitung di Excel memakai F dari master data dan rumus bagian 4.
 *   3. Tulis angka Excel ke $harapan di bawah, buat pengajuan lewat $this->buatMahasiswa() + HTTP
 *      (lihat AlurPengajuanTest), verifikasi, lalu bandingkan dengan hasil_kecocokan.
 * JANGAN menyalin angka dari output kode — itu bukan golden test.
 */
class GoldenTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_mahasiswa_dummy_sama_dengan_hitungan_excel(): void
    {
        $this->markTestIncomplete('Menunggu angka hitungan manual Excel dari tim (lihat docblock).');
    }
}
