<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Peminatan;
use App\Models\PengajuanProfil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Status Verifikasi: daftar pengajuan milik mahasiswa (viewSubmissionStatus) + detailnya.
 */
class StatusVerifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $mahasiswa = $this->mahasiswa($request);
        $status = StatusPengajuan::tryFrom((string) $request->query('status'));
        $cari = trim((string) $request->query('q'));

        $semua = $mahasiswa->pengajuan()->with(['peminatan', 'jobProfile', 'profilTalenta.hasilKecocokan'])
            ->withCount(['kegiatan', 'nilaiMataKuliah as jumlah_mk' => fn ($q) => $q->where('sudah_diambil', true)])
            ->get();

        $tampil = $semua
            ->when($status, fn ($c) => $c->where('status', $status))
            ->when($cari !== '', fn ($c) => $c->filter(fn (PengajuanProfil $p) => str_contains(
                mb_strtolower("pengajuan #{$p->nomor_pengajuan} {$p->kode_peminatan} {$p->jobProfile->nama_job_profile}"),
                mb_strtolower($cari),
            )))
            ->values();

        return view('mahasiswa.status-verifikasi.index', [
            'pengajuan' => $tampil,
            'total' => $semua->count(),
            'jumlahPerStatus' => collect(StatusPengajuan::cases())->mapWithKeys(fn ($s) => [$s->value => $semua->where('status', $s)->count()]),
            'statusAktif' => $status,
            'cari' => $cari,
            'profilAktifId' => $semua->firstWhere('status', StatusPengajuan::Terverifikasi)?->id_pengajuan,
        ]);
    }

    public function show(Request $request, int $nomor): View
    {
        $mahasiswa = $this->mahasiswa($request);
        $pengajuan = $mahasiswa->pengajuan()
            ->where('nomor_pengajuan', $nomor)
            ->with(['peminatan', 'jobProfile', 'kegiatan.kategori.rubrik', 'kegiatan.kompetensi', 'kegiatan.dokumen', 'nilaiMataKuliah', 'dokumen',
                'profilTalenta.parameter', 'profilTalenta.hasilKecocokan.jobProfile'])
            ->firstOrFail();

        return view('mahasiswa.status-verifikasi.show', [
            'pengajuan' => $pengajuan,
            'mahasiswa' => $mahasiswa,
            'peminatan' => Peminatan::terurut(['mataKuliah']),
        ]);
    }

    /** Lihat dokumen (KHS / bukti kegiatan) milik pengajuan sendiri. */
    public function dokumen(Request $request, Dokumen $dokumen): StreamedResponse
    {
        abort_unless($dokumen->pengajuan->id_user === $request->user()->id_user, 404);
        abort_unless(Storage::disk('local')->exists($dokumen->path_file), 404);

        return Storage::disk('local')->response($dokumen->path_file, $dokumen->nama_file);
    }
}
