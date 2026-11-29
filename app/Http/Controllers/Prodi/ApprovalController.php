<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Peminatan;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Approval pengajuan profil karier oleh admin Prodi:
 * daftar (tab status, cari, filter, urutkan) → detail → Verifikasi / Tolak (dengan catatan).
 */
class ApprovalController extends Controller
{
    private const PER_HALAMAN = 10;

    private const URUTAN = ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'nama' => 'Nama A-Z'];

    public function index(Request $request): View
    {
        $status = StatusPengajuan::tryFrom((string) $request->query('status'));
        $cari = trim((string) $request->query('q'));
        $angkatan = $request->integer('angkatan') ?: null;
        $peminatanId = $request->integer('peminatan') ?: null;
        $urutan = array_key_exists($request->query('urutan'), self::URUTAN) ? $request->query('urutan') : 'terbaru';

        // Filter yang berlaku untuk semua tab (angka di tab ikut menyesuaikan).
        $dasar = Pengajuan::query()
            ->join('users', 'users.id', '=', 'pengajuan.user_id')
            ->when($cari !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('users.name', 'like', "%{$cari}%")
                ->orWhere('users.nim', 'like', "%{$cari}%")))
            ->when($angkatan, fn (Builder $q) => $q->where('users.angkatan', $angkatan))
            ->when($peminatanId, fn (Builder $q) => $q->where('pengajuan.peminatan_id', $peminatanId));

        $jumlah = (clone $dasar)->selectRaw('pengajuan.status, count(*) as total')->groupBy('pengajuan.status')->pluck('total', 'status');

        $pengajuan = (clone $dasar)
            ->select('pengajuan.*')
            ->when($status, fn (Builder $q) => $q->where('pengajuan.status', $status))
            ->with(['user', 'peminatan'])
            ->withCount('kegiatan')
            ->when($urutan === 'terbaru', fn (Builder $q) => $q->latest('pengajuan.created_at'))
            ->when($urutan === 'terlama', fn (Builder $q) => $q->oldest('pengajuan.created_at'))
            ->when($urutan === 'nama', fn (Builder $q) => $q->orderBy('users.name'))
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        // Jumlah nilai MK per mahasiswa di halaman ini (untuk "20 MK · 4 kegiatan").
        $jumlahMk = DB::table('nilai_mata_kuliah')
            ->whereIn('user_id', $pengajuan->pluck('user_id'))
            ->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total', 'user_id');

        return view('prodi.approval.index', [
            'pengajuan' => $pengajuan,
            'jumlahPerStatus' => $jumlah,
            'totalSemua' => $jumlah->sum(),
            'jumlahMk' => $jumlahMk,
            'filter' => compact('status', 'cari', 'angkatan', 'peminatanId', 'urutan'),
            'pilihanAngkatan' => range(config('potensi.angkatan.dari'), config('potensi.angkatan.sampai')),
            'pilihanPeminatan' => Peminatan::orderBy('urutan')->get(['id', 'kode']),
            'pilihanUrutan' => self::URUTAN,
        ]);
    }

    public function show(Pengajuan $pengajuan): View
    {
        $pengajuan->load(['user.dataAkademik', 'peminatan', 'jobProfile', 'kegiatan']);
        $user = $pengajuan->user;

        return view('prodi.approval.show', [
            'pengajuan' => $pengajuan,
            'user' => $user,
            'dataAkademik' => $user->dataAkademik,
            'nilai' => $user->nilaiMataKuliah()->get()->keyBy('mata_kuliah_id'),
            'peminatan' => Peminatan::with('mataKuliah')->orderBy('urutan')->get(),
            'namaSkill' => Skill::whereIn('id', $pengajuan->kegiatan->flatMap(fn (Kegiatan $k) => [
                $k->hard_skill_utama_id, $k->soft_skill_utama_id, ...($k->hard_skill_pendukung ?? []), ...($k->soft_skill_pendukung ?? []),
            ])->unique())->pluck('nama', 'id'),
        ]);
    }

    public function verifikasi(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanMasihMenunggu($pengajuan);

        $pengajuan->update([
            'status' => StatusPengajuan::Terverifikasi,
            'catatan_prodi' => null,
            'diverifikasi_at' => now(),
            'diverifikasi_oleh' => $request->user()->id,
        ]);

        return redirect()->route('prodi.approval.show', $pengajuan)->with('popup', [
            'judul' => 'Pengajuan berhasil diverifikasi',
            'pesan' => "Profil talenta {$pengajuan->user->name} kini dihitung dari Pengajuan #{$pengajuan->nomor} dan langsung tampil di dashboard mahasiswa.",
            'tombol' => 'Kembali ke daftar approval',
            'link' => route('prodi.approval.index'),
        ]);
    }

    public function tolak(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanMasihMenunggu($pengajuan);

        $data = $request->validateWithBag('tolak', [
            'catatan_prodi' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'catatan_prodi.required' => 'Catatan wajib diisi supaya mahasiswa tahu apa yang perlu diperbaiki.',
            'catatan_prodi.min' => 'Catatan minimal 10 karakter.',
        ]);

        $pengajuan->update([
            'status' => StatusPengajuan::Ditolak,
            'catatan_prodi' => $data['catatan_prodi'],
            'diverifikasi_at' => now(),
            'diverifikasi_oleh' => $request->user()->id,
        ]);

        return redirect()->route('prodi.approval.show', $pengajuan)->with('popup', [
            'judul' => 'Pengajuan ditolak',
            'pesan' => "Catatan sudah dikirim ke {$pengajuan->user->name}. Mahasiswa bisa memperbaiki lalu mengajukan ulang.",
            'tombol' => 'Kembali ke daftar approval',
            'link' => route('prodi.approval.index'),
        ]);
    }

    /** File bukti kegiatan (Prodi boleh melihat semua). */
    public function bukti(Kegiatan $kegiatan): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($kegiatan->bukti_path), 404);

        return Storage::disk('local')->response($kegiatan->bukti_path, $kegiatan->bukti_nama_file);
    }

    /** File KHS mahasiswa. */
    public function khs(User $user): StreamedResponse
    {
        $data = $user->dataAkademik;
        abort_unless($data && Storage::disk('local')->exists($data->khs_path), 404);

        return Storage::disk('local')->response($data->khs_path, $data->khs_nama_file);
    }

    /** Pengajuan yang sudah diputuskan tidak boleh diubah lagi (mencegah verifikasi ganda). */
    private function pastikanMasihMenunggu(Pengajuan $pengajuan): void
    {
        if (! $pengajuan->masihMenunggu()) {
            throw ValidationException::withMessages([
                'pengajuan' => "Pengajuan ini sudah {$pengajuan->status->label()}, jadi tidak bisa diubah lagi.",
            ]);
        }
    }
}
