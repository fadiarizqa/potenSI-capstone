<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\JobProfile;
use App\Models\Kegiatan;
use App\Models\Peminatan;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Models\User;
use App\Support\DashboardMahasiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Data Mahasiswa (Prodi): seluruh mahasiswa + status data & profil talentanya.
 * Status mahasiswa = status pengajuan TERAKHIR-nya; "belum" = belum pernah mengajukan.
 */
class DataMahasiswaController extends Controller
{
    private const PER_HALAMAN = 10;

    private const TAB = ['ringkasan', 'akademik', 'non-akademik'];

    public function index(Request $request): View
    {
        $filter = $this->filter($request);

        return view('prodi.data-mahasiswa.index', [
            'mahasiswa' => $this->query($filter)->orderBy('users.name')->paginate(self::PER_HALAMAN)->withQueryString(),
            'filter' => $filter,
            'kodePeminatan' => Peminatan::pluck('kode', 'id'),
            'namaJob' => JobProfile::pluck('nama', 'id'),
            'pilihanAngkatan' => collect(range(config('potensi.angkatan.sampai'), config('potensi.angkatan.dari')))->mapWithKeys(fn ($t) => [$t => "Angkatan $t"])->all(),
            'pilihanPeminatan' => Peminatan::orderBy('urutan')->pluck('kode', 'id')->all(),
            'pilihanStatus' => ['terverifikasi' => 'Terverifikasi', 'menunggu' => 'Menunggu Diverifikasi', 'ditolak' => 'Ditolak', 'belum' => 'Belum Mengajukan'],
            'pilihanJob' => JobProfile::orderBy('nama')->pluck('nama', 'id')->all(),
            'warna' => config('potensi.warna_peminatan'),
        ]);
    }

    public function show(Request $request, User $user): View
    {
        abort_unless($user->isMahasiswa(), 404);

        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'ringkasan';
        $dashboard = DashboardMahasiswa::untuk($user);
        $terakhir = $dashboard['pengajuanTerakhir'];
        // Data akademik / non-akademik diambil dari profil aktif; kalau belum ada, dari pengajuan terakhir.
        $acuan = $dashboard['profil'] ?? $terakhir?->load('kegiatan');

        return view('prodi.data-mahasiswa.show', [
            'user' => $user->load('dataAkademik'),
            'tab' => $tab,
            'terakhir' => $terakhir,
            'acuan' => $acuan,
            'nilai' => $user->nilaiMataKuliah()->get()->keyBy('mata_kuliah_id'),
            'peminatan' => Peminatan::with('mataKuliah')->orderBy('urutan')->get(),
            'namaSkill' => Skill::whereIn('id', ($acuan?->kegiatan ?? collect())->flatMap(fn (Kegiatan $k) => [
                $k->hard_skill_utama_id, $k->soft_skill_utama_id, ...($k->hard_skill_pendukung ?? []), ...($k->soft_skill_pendukung ?? []),
            ])->unique())->pluck('nama', 'id'),
            ...$dashboard,
        ]);
    }

    /** Unduh daftar mahasiswa (sesuai filter yang sedang aktif) sebagai .xlsx. */
    public function unduh(Request $request): StreamedResponse
    {
        $filter = $this->filter($request);
        $kodePeminatan = Peminatan::pluck('kode', 'id');
        $namaJob = JobProfile::pluck('nama', 'id');
        $status = collect(StatusPengajuan::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]);

        return response()->streamDownload(function () use ($filter, $kodePeminatan, $namaJob, $status) {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(['NIM', 'Nama', 'Email', 'No. telepon', 'Angkatan', 'Kelas', 'Peminatan', 'Status data', 'Pengajuan terakhir', 'Job profile dituju']));

            $this->query($filter)->orderBy('users.name')->chunk(500, function ($rows) use ($writer, $kodePeminatan, $namaJob, $status) {
                foreach ($rows as $m) {
                    $writer->addRow(Row::fromValues([
                        (string) $m->nim, $m->name, (string) $m->email, (string) $m->phone, $m->angkatan, (string) $m->kelas,
                        $kodePeminatan[$m->pt_peminatan_id] ?? '',
                        $m->pt_status ? $status[$m->pt_status] : 'Belum Mengajukan',
                        $m->pt_nomor ? "#{$m->pt_nomor}" : '',
                        $namaJob[$m->pt_job_profile_id] ?? '',
                    ]));
                }
            });

            $writer->close();
        }, 'data-mahasiswa-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{cari: string, angkatan: ?int, peminatanId: ?int, status: ?string, jobId: ?int}
     */
    private function filter(Request $request): array
    {
        $status = $request->query('status');

        return [
            'cari' => trim((string) $request->query('q')),
            'angkatan' => $request->integer('angkatan') ?: null,
            'peminatanId' => $request->integer('peminatan') ?: null,
            'status' => in_array($status, ['terverifikasi', 'menunggu', 'ditolak', 'belum'], true) ? $status : null,
            'jobId' => $request->integer('job') ?: null,
        ];
    }

    /**
     * Mahasiswa + kolom pengajuan terakhirnya (pt_status, pt_nomor, pt_peminatan_id, pt_job_profile_id).
     *
     * @param  array{cari: string, angkatan: ?int, peminatanId: ?int, status: ?string, jobId: ?int}  $f
     * @return Builder<User>
     */
    private function query(array $f): Builder
    {
        $terakhir = Pengajuan::query()
            ->whereIn('id', DB::table('pengajuan')->selectRaw('max(id)')->groupBy('user_id'))
            ->select(['user_id', 'status', 'nomor', 'peminatan_id', 'job_profile_id', 'id']);

        return User::query()
            ->where('users.role', Role::Mahasiswa)
            ->leftJoinSub($terakhir, 'pt', 'pt.user_id', '=', 'users.id')
            ->select('users.*', 'pt.status as pt_status', 'pt.nomor as pt_nomor', 'pt.peminatan_id as pt_peminatan_id', 'pt.job_profile_id as pt_job_profile_id')
            ->when($f['cari'] !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('users.name', 'like', "%{$f['cari']}%")->orWhere('users.nim', 'like', "%{$f['cari']}%")))
            ->when($f['angkatan'], fn (Builder $q) => $q->where('users.angkatan', $f['angkatan']))
            ->when($f['peminatanId'], fn (Builder $q) => $q->where('pt.peminatan_id', $f['peminatanId']))
            ->when($f['jobId'], fn (Builder $q) => $q->where('pt.job_profile_id', $f['jobId']))
            ->when($f['status'] === 'belum', fn (Builder $q) => $q->whereNull('pt.id'))
            ->when($f['status'] && $f['status'] !== 'belum', fn (Builder $q) => $q->where('pt.status', $f['status']));
    }
}
