<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\JobProfile;
use App\Models\Mahasiswa;
use App\Models\Peminatan;
use App\Support\AsalHalaman;
use App\Support\DashboardMahasiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataMahasiswaController extends Controller
{
    private const PER_HALAMAN = 10;

    private const TAB = ['ringkasan', 'akademik', 'non-akademik', 'riwayat'];

    public function index(Request $request): View
    {
        $filter = $this->filter($request);

        return view('prodi.data-mahasiswa.index', [
            'mahasiswa' => $this->query($filter)->orderBy('mahasiswa.nama_lengkap')->paginate(self::PER_HALAMAN)->withQueryString(),
            'filter' => $filter,
            'namaJob' => JobProfile::pluck('nama_job_profile', 'id_job_profile'),
            'pilihanAngkatan' => collect(range(config('potensi.angkatan.sampai'), config('potensi.angkatan.dari')))->mapWithKeys(fn ($t) => [$t => "Angkatan $t"])->all(),
            'pilihanPeminatan' => Peminatan::terurut()->pluck('kode_peminatan', 'kode_peminatan')->all(),
            'pilihanStatus' => $this->pilihanStatus(),
            'pilihanJob' => JobProfile::orderBy('nama_job_profile')->pluck('nama_job_profile', 'id_job_profile')->all(),
            'warna' => config('potensi.warna_peminatan'),
        ]);
    }

    public function show(Request $request, Mahasiswa $mahasiswa): View
    {
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'ringkasan';
        $dashboard = DashboardMahasiswa::untuk($mahasiswa, DashboardMahasiswa::radarDariRequest($request), DashboardMahasiswa::radarPengajuanDariRequest($request));
        $terakhir = $dashboard['pengajuanTerakhir'];
        $acuan = $dashboard['profil'] ?? $terakhir;
        $acuan?->load(['kegiatan.kategori.rubrik', 'kegiatan.kompetensi', 'kegiatan.dokumen', 'nilaiMataKuliah', 'dokumen']);

        return view('prodi.data-mahasiswa.show', [
            'mahasiswa' => $mahasiswa,
            'tab' => $tab,
            'terakhir' => $terakhir,
            'acuan' => $acuan,
            'menungguVerifikasi' => $mahasiswa->pengajuan()->where('status', StatusPengajuan::Menunggu)->first(),
            'kembali' => AsalHalaman::untukProfil($request, $mahasiswa),
            'peminatan' => Peminatan::terurut(['mataKuliah']),
            ...$dashboard,
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        $filter = $this->filter($request);
        $namaJob = JobProfile::pluck('nama_job_profile', 'id_job_profile');
        $status = collect(StatusPengajuan::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]);

        return response()->streamDownload(function () use ($filter, $namaJob, $status) {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(['NIM', 'Nama', 'Email', 'No. telepon', 'Angkatan', 'Kelas', 'IPK', 'Jumlah SKS', 'Peminatan', 'Status data', 'Pengajuan terakhir', 'Job profile dituju', 'Job role teratas', 'Kecocokan teratas (%)']));

            $this->query($filter)->orderBy('mahasiswa.nama_lengkap')->chunk(500, function ($rows) use ($writer, $namaJob, $status) {
                foreach ($rows as $m) {
                    $writer->addRow(Row::fromValues([
                        (string) $m->nim, $m->nama_lengkap, (string) $m->email, (string) $m->no_telepon, $m->angkatan, (string) $m->kelas,
                        $m->ipk !== null ? (float) $m->ipk : '', $m->jumlah_sks ?? '',
                        (string) $m->pt_kode_peminatan,
                        $m->pt_status ? $status[$m->pt_status] : 'Belum Mengajukan',
                        $m->pt_nomor ? "#{$m->pt_nomor}" : '',
                        $namaJob[$m->pt_id_job_profile] ?? '',
                        $namaJob[$m->top_id_job_profile] ?? '',
                        $m->top_nilai !== null ? (int) round($m->top_nilai * 100) : '',
                    ]));
                }
            });

            $writer->close();
        }, 'data-mahasiswa-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function pilihanStatus(): array
    {
        return collect(StatusPengajuan::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all() + ['belum' => 'Belum Mengajukan'];
    }

    private function filter(Request $request): array
    {
        $status = (string) $request->query('status');
        $peminatan = (string) $request->query('peminatan');

        return [
            'cari' => trim((string) $request->query('q')),
            'angkatan' => $request->integer('angkatan') ?: null,
            'peminatan' => in_array($peminatan, Peminatan::URUTAN, true) ? $peminatan : null,
            'status' => array_key_exists($status, $this->pilihanStatus()) ? $status : null,
            'jobId' => $request->integer('job') ?: null,
        ];
    }

    private function query(array $f): Builder
    {
        $terakhir = DB::table('pengajuan_profil')
            ->whereIn('id_pengajuan', DB::table('pengajuan_profil')->selectRaw('max(id_pengajuan)')->groupBy('id_user'))
            ->select(['id_user', 'status', 'nomor_pengajuan', 'kode_peminatan', 'id_job_profile', 'id_pengajuan']);

        $teratas = DashboardController::profilAktif()
            ->join('hasil_kecocokan', fn ($j) => $j->on('hasil_kecocokan.id_profil', '=', 'profil_talenta.id_profil')->where('hasil_kecocokan.peringkat', 1))
            ->select(['pengajuan_profil.id_user', 'hasil_kecocokan.id_job_profile', 'hasil_kecocokan.nilai_preferensi']);

        return Mahasiswa::query()
            ->leftJoinSub($terakhir, 'pt', 'pt.id_user', '=', 'mahasiswa.id_user')
            ->leftJoinSub($teratas, 'top', 'top.id_user', '=', 'mahasiswa.id_user')
            ->select('mahasiswa.*', 'pt.status as pt_status', 'pt.nomor_pengajuan as pt_nomor', 'pt.kode_peminatan as pt_kode_peminatan',
                'pt.id_job_profile as pt_id_job_profile', 'top.id_job_profile as top_id_job_profile', 'top.nilai_preferensi as top_nilai')
            ->when($f['cari'] !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('mahasiswa.nama_lengkap', 'like', "%{$f['cari']}%")->orWhere('mahasiswa.nim', 'like', "%{$f['cari']}%")))
            ->when($f['angkatan'], fn (Builder $q) => $q->where('mahasiswa.angkatan', $f['angkatan']))
            ->when($f['peminatan'], fn (Builder $q) => $q->where('pt.kode_peminatan', $f['peminatan']))
            ->when($f['jobId'], fn (Builder $q) => $q->where('pt.id_job_profile', $f['jobId']))
            ->when($f['status'] === 'belum', fn (Builder $q) => $q->whereNull('pt.id_pengajuan'))
            ->when($f['status'] && $f['status'] !== 'belum', fn (Builder $q) => $q->where('pt.status', $f['status']));
    }
}
