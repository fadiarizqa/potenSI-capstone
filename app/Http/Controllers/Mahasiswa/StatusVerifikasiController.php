<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Peminatan;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Support\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Status Verifikasi: daftar pengajuan milik mahasiswa + detailnya.
 */
class StatusVerifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = StatusPengajuan::tryFrom((string) $request->query('status'));
        $cari = trim((string) $request->query('q'));

        $semua = $user->pengajuan()->with(['peminatan', 'jobProfile'])->withCount('kegiatan')->get();

        $tampil = $semua
            ->when($status, fn ($c) => $c->where('status', $status))
            ->when($cari !== '', fn ($c) => $c->filter(fn (Pengajuan $p) => str_contains(
                mb_strtolower("pengajuan #{$p->nomor} {$p->peminatan->kode} {$p->jobProfile->nama}"),
                mb_strtolower($cari),
            )))
            ->values();

        return view('mahasiswa.status-verifikasi.index', [
            'pengajuan' => $tampil,
            'total' => $semua->count(),
            'jumlahPerStatus' => collect(StatusPengajuan::cases())->mapWithKeys(fn ($s) => [$s->value => $semua->where('status', $s)->count()]),
            'statusAktif' => $status,
            'cari' => $cari,
            'jumlahMk' => $user->nilaiMataKuliah()->count(),
            'profilAktifId' => $semua->firstWhere('status', StatusPengajuan::Terverifikasi)?->id,
        ]);
    }

    public function show(Request $request, int $nomor): View
    {
        $user = $request->user()->load('dataAkademik');
        $pengajuan = $user->pengajuan()
            ->where('nomor', $nomor)
            ->with(['peminatan', 'jobProfile', 'kegiatan'])
            ->firstOrFail();

        return view('mahasiswa.status-verifikasi.show', [
            'pengajuan' => $pengajuan,
            'user' => $user,
            'dataAkademik' => $user->dataAkademik,
            'nilai' => $user->nilaiMataKuliah()->get()->keyBy('mata_kuliah_id'),
            'peminatan' => Peminatan::with('mataKuliah')->orderBy('urutan')->get(),
            'semester' => $user->angkatan ? Semester::berjalan($user->angkatan) : 8,
            // Nama semua skill yang dipakai kegiatan (utama + pendukung), untuk modal detail kegiatan.
            'namaSkill' => Skill::whereIn('id', $pengajuan->kegiatan->flatMap(fn (Kegiatan $k) => [
                $k->hard_skill_utama_id, $k->soft_skill_utama_id, ...($k->hard_skill_pendukung ?? []), ...($k->soft_skill_pendukung ?? []),
            ])->unique())->pluck('nama', 'id'),
        ]);
    }

    /** Lihat file bukti kegiatan (hanya pemilik pengajuan). */
    public function bukti(Request $request, Kegiatan $kegiatan): StreamedResponse
    {
        abort_unless($kegiatan->pengajuan->user_id === $request->user()->id, 404);
        abort_unless(Storage::disk('local')->exists($kegiatan->bukti_path), 404);

        return Storage::disk('local')->response($kegiatan->bukti_path, $kegiatan->bukti_nama_file);
    }
}
