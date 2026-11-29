<?php

namespace Tests\Unit;

use App\Support\Semester;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SemesterTest extends TestCase
{
    /**
     * @return array<string, array{int, string, int}>
     */
    public static function semesterProvider(): array
    {
        return [
            'baru masuk (Agustus)' => [2024, '2024-08-20', 1],
            'Januari masih semester ganjil' => [2024, '2025-01-10', 1],
            'Februari semester genap' => [2024, '2025-02-10', 2],
            'Juli masih semester genap' => [2024, '2025-07-30', 2],
            'tahun ke-3 ganjil' => [2024, '2026-11-15', 5],
            'angkatan tahun depan tetap minimal 1' => [2027, '2026-11-15', 1],
        ];
    }

    #[DataProvider('semesterProvider')]
    public function test_semester_berjalan(int $angkatan, string $tanggal, int $expected): void
    {
        $this->assertSame($expected, Semester::berjalan($angkatan, Carbon::parse($tanggal)));
    }
}
