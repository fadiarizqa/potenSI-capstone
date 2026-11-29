<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Peminatan;
use App\Models\PengajuanProfil;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Approval pengajuan oleh admin prodi (viewSubmissions, searchSubmissions, filterSubmissions,
 * approveSubmissions, rejectSubmission): daftar → detail → Verifikasi / Tolak (dengan catatan).
 * Verifikasi langsung menghitung profil talenta (ProfilTalenta::calculate).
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
        $peminatan = Peminatan::find((string) $request->query('peminatan'))?->kode_peminatan;
        $urutan = array_key_exists((string) $request->query('urutan'), self::URUTAN) ? $request->query('urutan') : 'terbaru';

        // Filter yang berlaku untuk semua tab (angka di tab ikut menyesuaikan).
        $dasar = PengajuanProfil::query()
            ->join('mahasiswa', 'mahasiswa.id_user', '=', 'pengajuan_profil.id_user')
            ->when($cari !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('mahasiswa.nama_lengkap', 'like', "%{$cari}%")
                ->orWhere('mahasiswa.nim', 'like', "%{$cari}%")))
            ->when($angkatan, fn (Builder $q) => $q->where('mahasiswa.angkatan', $angkatan))
            ->when($peminatan, fn (Builder $q) => $q->where('pengajuan_profil.kode_peminatan', $peminatan));

        $jumlah = (clone $dasar)->selectRaw('pengajuan_profil.status, count(*) as total')->groupBy('pengajuan_profil.status')->pluck('total', 'status');

        $pengajuan = (clone $dasar)
            ->select('pengajuan_profil.*')
            ->when($status, fn (Builder $q) => $q->where('pengajuan_profil.status', $status))
            ->with(['mahasiswa', 'peminatan', 'jobProfile', 'profilTalenta.hasilKecocokan'])
            ->withCount(['kegiatan', 'nilaiMataKuliah as jumlah_mk' => fn ($q) => $q->where('sudah_diambil', true)])
            // Urutan kedua id_pengajuan: pengajuan di detik yang sama tetap urut stabil.
            ->when($urutan === 'terbaru', fn (Builder $q) => $q->orderByDesc('pengajuan_profil.tanggal_pengajuan')->orderByDesc('pengajuan_profil.id_pengajuan'))
            ->when($urutan === 'terlama', fn (Builder $q) => $q->orderBy('pengajuan_profil.tanggal_pengajuan')->orderBy('pengajuan_profil.id_pengajuan'))
            ->when($urutan === 'nama', fn (Builder $q) => $q->orderBy('mahasiswa.nama_lengkap')->orderByDesc('pengajuan_profil.id_pengajuan'))
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('prodi.approval.index', [
            'pengajuan' => $pengajuan,
            'jumlahPerStatus' => $jumlah,
            'totalSemua' => $jumlah->sum(),
            'filter' => compact('status', 'cari', 'angkatan', 'peminatan', 'urutan'),
            'pilihanAngkatan' => range(config('potensi.angkatan.dari'), config('potensi.angkatan.sampai')),
            'pilihanPeminatan' => Peminatan::terurut(),
            'pilihanUrutan' => self::URUTAN,
        ]);
    }

    public function show(PengajuanProfil $pengajuan): View
    {
        // profilTalenta.* = hasil kecocokan yang tercatat untuk pengajuan ini (ada setelah TERVERIFIKASI).
        $pengajuan->load(['mahasiswa', 'peminatan', 'jobProfile', 'kegiatan.kategori.rubrik', 'kegiatan.kompetensi', 'kegiatan.dokumen',
            'nilaiMataKuliah', 'dokumen', 'profilTalenta.parameter', 'profilTalenta.hasilKecocokan.jobProfile']);

        return view('prodi.approval.show', [
            'pengajuan' => $pengajuan,
            'mahasiswa' => $pengajuan->mahasiswa,
            'peminatan' => Peminatan::terurut(['mataKuliah']),
        ]);
    }

    public function verifikasi(Request $request, PengajuanProfil $pengajuan): RedirectResponse
    {
        $this->jalankan(fn () => $pengajuan->approve($request->user()));

        // Tetap di halaman detail: hasil kecocokan langsung tampil di bawah status.
        return redirect()->route('prodi.approval.show', $pengajuan)->with('popup', [
            'judul' => 'Pengajuan berhasil diverifikasi',
            'pesan' => "Profil talenta {$pengajuan->mahasiswa->nama_lengkap} sudah dihitung dari Pengajuan #{$pengajuan->nomor_pengajuan} dan tercatat di data mahasiswa.",
            'tombol' => 'Tutup',
            'tombolKedua' => 'Lihat profil talenta',
            'linkKedua' => route('prodi.data-mahasiswa.show', $pengajuan->mahasiswa),
        ]);
    }

    public function tolak(Request $request, PengajuanProfil $pengajuan): RedirectResponse
    {
        $this->jalankan(fn () => null, $pengajuan);

        $data = $request->validateWithBag('tolak', [
            'catatan_prodi' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'catatan_prodi.required' => 'Catatan wajib diisi supaya mahasiswa tahu apa yang perlu diperbaiki.',
            'catatan_prodi.min' => 'Catatan minimal 10 karakter.',
        ]);

        $this->jalankan(fn () => $pengajuan->reject($request->user(), $data['catatan_prodi']));

        return redirect()->route('prodi.approval.show', $pengajuan)->with('popup', [
            'judul' => 'Pengajuan ditolak',
            'pesan' => "Catatan sudah dikirim ke {$pengajuan->mahasiswa->nama_lengkap}. Mahasiswa bisa memperbaiki lalu mengajukan ulang.",
            'tombol' => 'Kembali ke daftar approval',
            'link' => route('prodi.approval.index'),
        ]);
    }

    /** Dokumen (KHS / bukti kegiatan) pengajuan mana pun. */
    public function dokumen(Dokumen $dokumen): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($dokumen->path_file), 404);

        return Storage::disk('local')->response($dokumen->path_file, $dokumen->nama_file);
    }

    /**
     * Jalankan aksi status; pelanggaran aturan bisnis (DomainException) jadi pesan validasi.
     * Kalau $cekMenunggu diisi, cukup pastikan pengajuan itu masih menunggu.
     */
    private function jalankan(callable $aksi, ?PengajuanProfil $cekMenunggu = null): void
    {
        if ($cekMenunggu && ! $cekMenunggu->masihMenunggu()) {
            throw ValidationException::withMessages([
                'pengajuan' => "Pengajuan ini sudah {$cekMenunggu->status->label()}, jadi tidak bisa diubah lagi.",
            ]);
        }

        try {
            $aksi();
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['pengajuan' => $e->getMessage()]);
        }
    }
}
