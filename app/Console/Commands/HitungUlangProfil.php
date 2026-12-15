<?php

namespace App\Console\Commands;

use App\Enums\StatusPengajuan;
use App\Models\ParameterPerhitungan;
use App\Models\PengajuanProfil;
use App\Models\ProfilTalenta;
use Illuminate\Console\Command;

/**
 * Menghitung ulang profil talenta semua pengajuan TERVERIFIKASI dengan parameter aktif.
 * Dipakai setelah master data atau parameter berubah (mis. pindah ke v1.3). Profil lama
 * pengajuan diganti; baris parameter lama tetap ada sehingga riwayat parameter terlacak.
 */
class HitungUlangProfil extends Command
{
    protected $signature = 'potensi:hitung-ulang
        {--pengajuan=* : Hanya id_pengajuan tertentu}
        {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Hitung ulang profil talenta pengajuan terverifikasi dengan parameter perhitungan aktif';

    public function handle(): int
    {
        $parameter = ParameterPerhitungan::aktif();

        $pengajuan = PengajuanProfil::where('status', StatusPengajuan::Terverifikasi)
            ->when($this->option('pengajuan'), fn ($q, array $id) => $q->whereIn('id_pengajuan', $id))
            ->with('mahasiswa:id_user,nim')
            ->orderBy('id_pengajuan')
            ->get();

        if ($pengajuan->isEmpty()) {
            $this->info('Tidak ada pengajuan terverifikasi yang perlu dihitung.');

            return self::SUCCESS;
        }

        $this->line("Parameter aktif #{$parameter->id_parameter}: α={$parameter->alpha}, β={$parameter->beta}, ambang={$parameter->ambang_kelayakan}");
        $this->line($parameter->keterangan ?? '');

        if (! $this->option('force') && ! $this->confirm("Hitung ulang {$pengajuan->count()} profil talenta?", true)) {
            return self::FAILURE;
        }

        $baris = [];
        foreach ($pengajuan as $p) {
            $lama = $p->profilTalenta()->with('hasilKecocokan.jobProfile')->first();
            $teratasLama = $lama?->hasilKecocokan->first();

            $baru = ProfilTalenta::calculate($p);
            $teratasBaru = $baru->hasilKecocokan()->with('jobProfile')->first();

            foreach ($baru->peringatan as $pesan) {
                $this->warn("Pengajuan {$p->id_pengajuan}: {$pesan}");
            }

            $baris[] = [
                $p->id_pengajuan,
                $p->mahasiswa?->nim,
                $teratasLama ? "{$teratasLama->jobProfile->nama_job_profile} ".number_format($teratasLama->nilai_preferensi, 3) : '–',
                $teratasBaru ? "{$teratasBaru->jobProfile->nama_job_profile} ".number_format($teratasBaru->nilai_preferensi, 3) : '–',
            ];
        }

        $this->table(['Pengajuan', 'NIM', 'Teratas sebelumnya', 'Teratas sekarang'], $baris);
        $this->info(count($baris).' profil talenta dihitung ulang dengan parameter #'.$parameter->id_parameter.'.');

        return self::SUCCESS;
    }
}
