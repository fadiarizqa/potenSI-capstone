<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Peminatan;
use App\Models\PengajuanProfil;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $angkatanTersedia = range(config('potensi.angkatan.dari'), config('potensi.angkatan.sampai'));
        $angkatan = fn (string $param) => in_array($request->integer($param), $angkatanTersedia, true) ? $request->integer($param) : null;

        $peminatan = Peminatan::terurut();
        $jobMode = $request->query('job_mode') === 'cocok' ? 'cocok' : 'dituju';
        $jobPeminatan = $peminatan->firstWhere('kode_peminatan', (string) $request->query('job_peminatan'))?->kode_peminatan;

        return view('prodi.dashboard', [
            'angkatanTersedia' => $angkatanTersedia,
            'peminatan' => $peminatan,
            'warna' => config('potensi.warna_peminatan'),
            'mahasiswaAktif' => Mahasiswa::count(),
            'menungguAkademik' => Mahasiswa::where('status_akademik', StatusPengajuan::Menunggu)->count(),
            'menungguPengajuan' => PengajuanProfil::where('status', StatusPengajuan::Menunggu)->count(),
            'layak' => $this->layak(),
            'status' => $this->statusPengisian($angkatan('status_angkatan')),
            'sebaran' => $this->sebaranPeminatan($angkatan('sebaran_angkatan'), $peminatan),
            'perKelas' => $this->peminatanPerKelas($angkatan('kelas_angkatan') ?? max($angkatanTersedia), (string) $request->query('kelas'), $peminatan),
            'jobRole' => $jobMode === 'cocok'
                ? $this->jobRolePalingCocok($angkatan('job_angkatan'), $jobPeminatan)
                : $this->jobRoleDituju($angkatan('job_angkatan'), $jobPeminatan),
            'jobMode' => $jobMode,
            'filter' => $request->query(),
        ]);
    }

    private function pengajuanTerakhir(?int $angkatan): Builder
    {
        return PengajuanProfil::query()
            ->whereIn('pengajuan_profil.id_pengajuan', fn ($q) => $q->selectRaw('max(id_pengajuan)')->from('pengajuan_profil')->groupBy('id_user'))
            ->join('mahasiswa', 'mahasiswa.id_user', '=', 'pengajuan_profil.id_user')
            ->when($angkatan, fn ($q) => $q->where('mahasiswa.angkatan', $angkatan));
    }

    public static function profilAktif(?int $angkatan = null): \Illuminate\Database\Query\Builder
    {
        $terverifikasiTerakhir = DB::table('pengajuan_profil')
            ->where('status', StatusPengajuan::Terverifikasi->value)
            ->selectRaw('max(id_pengajuan)')->groupBy('id_user');

        return DB::table('profil_talenta')
            ->join('pengajuan_profil', 'pengajuan_profil.id_pengajuan', '=', 'profil_talenta.id_pengajuan')
            ->join('mahasiswa', 'mahasiswa.id_user', '=', 'pengajuan_profil.id_user')
            ->whereIn('profil_talenta.id_pengajuan', $terverifikasiTerakhir)
            ->when($angkatan, fn ($q) => $q->where('mahasiswa.angkatan', $angkatan));
    }

    private function layak(): array
    {
        $dari = self::profilAktif()->count();
        // Kolom layak dihitung saat perhitungan (V ≥ ambang parameter yang dipakai profil itu).
        $jumlah = self::profilAktif()
            ->whereExists(fn ($q) => $q->from('hasil_kecocokan')
                ->whereColumn('hasil_kecocokan.id_profil', 'profil_talenta.id_profil')
                ->where('hasil_kecocokan.layak', true))
            ->count();

        return ['jumlah' => $jumlah, 'dari' => $dari, 'persen' => $dari ? round($jumlah / $dari * 100, 1) : 0];
    }

    private function statusPengisian(?int $angkatan): array
    {
        $total = Mahasiswa::when($angkatan, fn ($q) => $q->where('angkatan', $angkatan))->count();
        $jumlah = $this->pengajuanTerakhir($angkatan)
            ->selectRaw('pengajuan_profil.status, count(*) as total')->groupBy('pengajuan_profil.status')->pluck('total', 'status');

        $baris = [
            ['label' => 'Terverifikasi', 'jumlah' => (int) ($jumlah[StatusPengajuan::Terverifikasi->value] ?? 0), 'warna' => '#1e7f4f', 'status' => StatusPengajuan::Terverifikasi->value],
            ['label' => 'Menunggu verifikasi', 'jumlah' => (int) ($jumlah[StatusPengajuan::Menunggu->value] ?? 0), 'warna' => '#aa7408', 'status' => StatusPengajuan::Menunggu->value],
            ['label' => 'Ditolak', 'jumlah' => (int) ($jumlah[StatusPengajuan::Ditolak->value] ?? 0), 'warna' => '#c62828', 'status' => StatusPengajuan::Ditolak->value],
        ];
        $baris[] = ['label' => 'Belum mengisi', 'jumlah' => max(0, $total - array_sum(array_column($baris, 'jumlah'))), 'warna' => '#e3e5e8', 'status' => null];

        // Catatan persiapan UAT lanjutan no. 5: status data akademik (verifikasi terpisah dari pengajuan).
        $akademik = Mahasiswa::when($angkatan, fn ($q) => $q->where('angkatan', $angkatan))
            ->selectRaw('status_akademik, count(*) as total')->groupBy('status_akademik')->pluck('total', 'status_akademik');
        $barisAkademik = [
            ['label' => 'Disetujui', 'jumlah' => (int) ($akademik[StatusPengajuan::Terverifikasi->value] ?? 0), 'warna' => '#1e7f4f', 'status' => StatusPengajuan::Terverifikasi->value],
            ['label' => 'Menunggu verifikasi', 'jumlah' => (int) ($akademik[StatusPengajuan::Menunggu->value] ?? 0), 'warna' => '#aa7408', 'status' => StatusPengajuan::Menunggu->value],
            ['label' => 'Ditolak', 'jumlah' => (int) ($akademik[StatusPengajuan::Ditolak->value] ?? 0), 'warna' => '#c62828', 'status' => StatusPengajuan::Ditolak->value],
        ];

        foreach ([&$baris, &$barisAkademik] as &$kelompok) {
            foreach ($kelompok as &$b) {
                $b['persen'] = $total ? round($b['jumlah'] / $total * 100, 1) : 0;
            }
            unset($b);
        }
        unset($kelompok);

        return compact('angkatan', 'total', 'baris', 'barisAkademik');
    }

    private function sebaranPeminatan(?int $angkatan, Collection $peminatan): array
    {
        $jumlah = $this->pengajuanTerakhir($angkatan)
            ->selectRaw('pengajuan_profil.kode_peminatan, count(*) as total')->groupBy('pengajuan_profil.kode_peminatan')->pluck('total', 'kode_peminatan');
        $total = (int) $jumlah->sum();

        $baris = $peminatan->map(fn (Peminatan $p) => [
            'kode' => $p->kode_peminatan,
            'jumlah' => (int) ($jumlah[$p->kode_peminatan] ?? 0),
            'persen' => $total ? round(($jumlah[$p->kode_peminatan] ?? 0) / $total * 100, 1) : 0,
        ])->all();

        return compact('angkatan', 'total', 'baris');
    }

    private function peminatanPerKelas(int $angkatan, string $kelas, Collection $peminatan): array
    {
        $kelasTersedia = RegisterController::kelasUntuk($angkatan);
        $kelas = in_array($kelas, $kelasTersedia, true) ? $kelas : null;

        $data = $this->pengajuanTerakhir($angkatan)
            ->selectRaw('mahasiswa.kelas, pengajuan_profil.kode_peminatan, count(*) as total')
            ->groupBy('mahasiswa.kelas', 'pengajuan_profil.kode_peminatan')
            ->get();

        $kolom = collect($kelas ? [$kelas] : $kelasTersedia)->map(function (string $k) use ($data, $peminatan) {
            $per = $peminatan->mapWithKeys(fn (Peminatan $p) => [
                $p->kode_peminatan => (int) ($data->first(fn ($r) => $r->kelas === $k && $r->kode_peminatan === $p->kode_peminatan)?->total ?? 0),
            ])->all();

            return ['label' => $k, 'pendek' => substr($k, strrpos($k, '-') + 1), 'total' => array_sum($per), 'per' => $per];
        })->all();

        $skalaMaks = max(10, (int) ceil(max(array_column($kolom, 'total') ?: [0]) / 10) * 10);

        return compact('angkatan', 'kelasTersedia', 'kelas', 'kolom', 'skalaMaks');
    }

    private function jobRoleDituju(?int $angkatan, ?string $kodePeminatan): array
    {
        $rows = $this->pengajuanTerakhir($angkatan)
            ->when($kodePeminatan, fn ($q) => $q->where('pengajuan_profil.kode_peminatan', $kodePeminatan))
            ->join('job_profile', 'job_profile.id_job_profile', '=', 'pengajuan_profil.id_job_profile')
            ->selectRaw('job_profile.nama_job_profile as nama, job_profile.kode_peminatan as kode, count(*) as total')
            ->groupBy('job_profile.id_job_profile', 'job_profile.nama_job_profile', 'job_profile.kode_peminatan')
            ->orderByDesc('total')->orderBy('job_profile.nama_job_profile')
            ->get();

        return $this->barisJobRole($rows, $angkatan, $kodePeminatan);
    }

    private function jobRolePalingCocok(?int $angkatan, ?string $kodePeminatan): array
    {
        $rows = self::profilAktif($angkatan)
            ->join('hasil_kecocokan', fn ($j) => $j->on('hasil_kecocokan.id_profil', '=', 'profil_talenta.id_profil')->where('hasil_kecocokan.peringkat', 1))
            ->join('job_profile', 'job_profile.id_job_profile', '=', 'hasil_kecocokan.id_job_profile')
            ->when($kodePeminatan, fn ($q) => $q->where('job_profile.kode_peminatan', $kodePeminatan))
            ->selectRaw('job_profile.nama_job_profile as nama, job_profile.kode_peminatan as kode, count(*) as total')
            ->groupBy('job_profile.id_job_profile', 'job_profile.nama_job_profile', 'job_profile.kode_peminatan')
            ->orderByDesc('total')->orderBy('job_profile.nama_job_profile')
            ->get();

        return $this->barisJobRole($rows, $angkatan, $kodePeminatan);
    }

    private function barisJobRole(Collection $rows, ?int $angkatan, ?string $kodePeminatan): array
    {
        $total = (int) $rows->sum('total');

        return [
            'angkatan' => $angkatan,
            'peminatanId' => $kodePeminatan,
            'total' => $total,
            'baris' => $rows->map(fn ($r) => [
                'nama' => $r->nama, 'kode' => $r->kode, 'jumlah' => (int) $r->total,
                'persen' => $total ? round($r->total / $total * 100, 1) : 0,
            ])->all(),
        ];
    }
}
