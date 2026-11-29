<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Models\Peminatan;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Dashboard Prodi (Figma: "Dashboard Prodi").
 *
 * Semua angka dihitung dari data asli, KECUALI yang butuh rumus kecocokan
 * (kartu "Layak ≥ 1 job role" dan tab "Paling cocok") — itu ditampilkan sebagai
 * "menunggu rumus" sampai App\Support\SkorKegiatan / rumus kecocokan selesai.
 *
 * "Pengajuan terakhir" = pengajuan dengan nomor terbesar milik tiap mahasiswa.
 * Setiap kartu punya filter angkatan sendiri lewat query string.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $angkatanTersedia = range(config('potensi.angkatan.dari'), config('potensi.angkatan.sampai'));
        $angkatan = fn (string $param) => in_array($request->integer($param), $angkatanTersedia, true) ? $request->integer($param) : null;

        $peminatan = Peminatan::orderBy('urutan')->get(['id', 'kode', 'nama']);
        $warna = config('potensi.warna_peminatan');

        return view('prodi.dashboard', [
            'angkatanTersedia' => $angkatanTersedia,
            'peminatan' => $peminatan,
            'warna' => $warna,
            'mahasiswaAktif' => $this->mahasiswa(null)->count(),
            'status' => $this->statusPengisian($angkatan('status_angkatan')),
            'sebaran' => $this->sebaranPeminatan($angkatan('sebaran_angkatan'), $peminatan),
            'perKelas' => $this->peminatanPerKelas($angkatan('kelas_angkatan') ?? max($angkatanTersedia), (string) $request->query('kelas'), $peminatan),
            'jobRole' => $this->jobRoleDituju($angkatan('job_angkatan'), $request->integer('job_peminatan') ?: null),
            'jobMode' => $request->query('job_mode') === 'cocok' ? 'cocok' : 'dituju',
            'filter' => $request->query(),
        ]);
    }

    /** @return Builder<User> */
    private function mahasiswa(?int $angkatan): Builder
    {
        return User::where('role', Role::Mahasiswa)->when($angkatan, fn ($q) => $q->where('angkatan', $angkatan));
    }

    /** Pengajuan terakhir tiap mahasiswa (opsional: angkatan tertentu). @return Builder<Pengajuan> */
    private function pengajuanTerakhir(?int $angkatan): Builder
    {
        return Pengajuan::query()
            ->whereIn('pengajuan.id', fn ($q) => $q->selectRaw('max(id)')->from('pengajuan')->groupBy('user_id'))
            ->join('users', 'users.id', '=', 'pengajuan.user_id')
            ->when($angkatan, fn ($q) => $q->where('users.angkatan', $angkatan));
    }

    /**
     * Status pengisian: status pengajuan terakhir tiap mahasiswa + yang belum mengisi.
     *
     * @return array{angkatan: ?int, total: int, baris: list<array{label: string, jumlah: int, persen: float, warna: string, status: ?string}>}
     */
    private function statusPengisian(?int $angkatan): array
    {
        $total = $this->mahasiswa($angkatan)->count();
        $jumlah = $this->pengajuanTerakhir($angkatan)
            ->selectRaw('pengajuan.status, count(*) as total')->groupBy('pengajuan.status')->pluck('total', 'status');

        $baris = [
            ['label' => 'Terverifikasi', 'jumlah' => (int) ($jumlah['terverifikasi'] ?? 0), 'warna' => '#1e7f4f', 'status' => StatusPengajuan::Terverifikasi->value],
            ['label' => 'Menunggu verifikasi', 'jumlah' => (int) ($jumlah['menunggu'] ?? 0), 'warna' => '#aa7408', 'status' => StatusPengajuan::Menunggu->value],
            ['label' => 'Ditolak', 'jumlah' => (int) ($jumlah['ditolak'] ?? 0), 'warna' => '#c62828', 'status' => StatusPengajuan::Ditolak->value],
        ];
        $baris[] = ['label' => 'Belum mengisi', 'jumlah' => max(0, $total - array_sum(array_column($baris, 'jumlah'))), 'warna' => '#e3e5e8', 'status' => null];

        foreach ($baris as &$b) {
            $b['persen'] = $total ? round($b['jumlah'] / $total * 100, 1) : 0;
        }

        return compact('angkatan', 'total', 'baris');
    }

    /**
     * Sebaran peminatan dari pengajuan terakhir.
     *
     * @param  Collection<int, Peminatan>  $peminatan
     * @return array{angkatan: ?int, total: int, baris: list<array{kode: string, jumlah: int, persen: float}>}
     */
    private function sebaranPeminatan(?int $angkatan, Collection $peminatan): array
    {
        $jumlah = $this->pengajuanTerakhir($angkatan)
            ->selectRaw('pengajuan.peminatan_id, count(*) as total')->groupBy('pengajuan.peminatan_id')->pluck('total', 'peminatan_id');
        $total = (int) $jumlah->sum();

        $baris = $peminatan->map(fn (Peminatan $p) => [
            'kode' => $p->kode,
            'jumlah' => (int) ($jumlah[$p->id] ?? 0),
            'persen' => $total ? round(($jumlah[$p->id] ?? 0) / $total * 100, 1) : 0,
        ])->all();

        return compact('angkatan', 'total', 'baris');
    }

    /**
     * Jumlah mahasiswa per kelas, ditumpuk per peminatan (dari pengajuan terakhir).
     *
     * @param  Collection<int, Peminatan>  $peminatan
     * @return array{angkatan: int, kelasTersedia: list<string>, kelas: ?string, kolom: list<array{label: string, total: int, per: array<string, int>}>, skalaMaks: int}
     */
    private function peminatanPerKelas(int $angkatan, string $kelas, Collection $peminatan): array
    {
        $kelasTersedia = RegisterController::kelasUntuk($angkatan);
        $kelas = in_array($kelas, $kelasTersedia, true) ? $kelas : null;
        $kode = $peminatan->pluck('kode', 'id');

        $data = $this->pengajuanTerakhir($angkatan)
            ->selectRaw('users.kelas, pengajuan.peminatan_id, count(*) as total')
            ->groupBy('users.kelas', 'pengajuan.peminatan_id')
            ->get();

        $kolom = collect($kelas ? [$kelas] : $kelasTersedia)->map(function (string $k) use ($data, $kode) {
            $per = $kode->mapWithKeys(fn ($kd, $id) => [$kd => (int) ($data->first(fn ($r) => $r->kelas === $k && $r->peminatan_id === $id)?->total ?? 0)])->all();

            return ['label' => substr($k, -2), 'total' => array_sum($per), 'per' => $per];
        })->all();

        // Skala sumbu Y dibulatkan ke atas kelipatan 10 (minimal 10).
        $skalaMaks = max(10, (int) ceil(max(array_column($kolom, 'total') ?: [0]) / 10) * 10);

        return compact('angkatan', 'kelasTersedia', 'kelas', 'kolom', 'skalaMaks');
    }

    /**
     * Job profile yang dituju mahasiswa (dari pengajuan terakhir), terurut terbanyak.
     *
     * @return array{angkatan: ?int, peminatanId: ?int, total: int, baris: list<array{nama: string, kode: string, jumlah: int, persen: float}>}
     */
    private function jobRoleDituju(?int $angkatan, ?int $peminatanId): array
    {
        $rows = $this->pengajuanTerakhir($angkatan)
            ->when($peminatanId, fn ($q) => $q->where('pengajuan.peminatan_id', $peminatanId))
            ->join('job_profiles', 'job_profiles.id', '=', 'pengajuan.job_profile_id')
            ->join('peminatan', 'peminatan.id', '=', 'job_profiles.peminatan_id')
            ->selectRaw('job_profiles.nama, peminatan.kode, count(*) as total')
            ->groupBy('job_profiles.id', 'job_profiles.nama', 'peminatan.kode')
            ->orderByDesc('total')->orderBy('job_profiles.nama')
            ->get();
        $total = (int) $rows->sum('total');

        $baris = $rows->map(fn ($r) => [
            'nama' => $r->nama, 'kode' => $r->kode, 'jumlah' => (int) $r->total,
            'persen' => $total ? round($r->total / $total * 100, 1) : 0,
        ])->all();

        return compact('angkatan', 'peminatanId', 'total', 'baris');
    }
}
