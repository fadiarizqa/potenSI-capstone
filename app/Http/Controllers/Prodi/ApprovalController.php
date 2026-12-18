<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Peminatan;
use App\Models\PengajuanProfil;
use App\Support\AsalHalaman;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApprovalController extends Controller
{
    private const PER_HALAMAN = 10;

    /** Pilihan urutan daftar, dipakai juga oleh Approval Akademik. */
    public const URUTAN = ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'nama' => 'Nama A-Z'];

    public function index(Request $request): View
    {
        // Sama seperti Approval Akademik: tab default Menunggu Verifikasi, 'semua' untuk semua status.
        $status = $request->query('status') === 'semua' ? null : (StatusPengajuan::tryFrom((string) $request->query('status')) ?? StatusPengajuan::Menunggu);
        $cari = trim((string) $request->query('q'));
        $angkatan = $request->integer('angkatan') ?: null;
        $peminatan = Peminatan::find((string) $request->query('peminatan'))?->kode_peminatan;
        $urutan = array_key_exists((string) $request->query('urutan'), self::URUTAN) ? $request->query('urutan') : 'terbaru';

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

    public function show(Request $request, PengajuanProfil $pengajuan): View
    {
        $pengajuan->load(['mahasiswa', 'peminatan', 'jobProfile', 'kegiatan.kategori.rubrik', 'kegiatan.kompetensi', 'kegiatan.dokumen',
            'nilaiMataKuliah', 'dokumen', 'profilTalenta.parameter', 'profilTalenta.hasilKecocokan.jobProfile']);

        return view('prodi.approval.show', [
            'pengajuan' => $pengajuan,
            'mahasiswa' => $pengajuan->mahasiswa,
            'peminatan' => Peminatan::terurut(['mataKuliah']),
            'kembali' => AsalHalaman::untukDetail($request, $pengajuan->mahasiswa, 'prodi.approval.index', 'Approval Kecocokan'),
        ]);
    }

    public function verifikasi(Request $request, PengajuanProfil $pengajuan): RedirectResponse
    {
        $this->jalankan(fn () => $pengajuan->approve($request->user(), $this->persetujuanKegiatan($request, $pengajuan)));

        $kembali = AsalHalaman::untukDetail($request, $pengajuan->mahasiswa, 'prodi.approval.index', 'Approval Kecocokan');

        return redirect()->route('prodi.approval.show', [$pengajuan, ...$kembali['query']])->with('popup', [
            'judul' => 'Pengajuan berhasil diverifikasi',
            'pesan' => "Profil talenta {$pengajuan->mahasiswa->nama_lengkap} sudah dihitung dari Pengajuan #{$pengajuan->nomor_pengajuan} dan tercatat di data mahasiswa.",
            'tombol' => 'Tutup',
            'tombolKedua' => 'Lihat profil talenta',
            'linkKedua' => route('prodi.data-mahasiswa.show', [$pengajuan->mahasiswa, ...AsalHalaman::dariPengajuan($pengajuan)]),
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

        $kembali = AsalHalaman::untukDetail($request, $pengajuan->mahasiswa, 'prodi.approval.index', 'daftar approval');

        return redirect()->route('prodi.approval.show', [$pengajuan, ...$kembali['query']])->with('popup', [
            'judul' => 'Pengajuan ditolak',
            'pesan' => "Catatan sudah dikirim ke {$pengajuan->mahasiswa->nama_lengkap}. Mahasiswa bisa memperbaiki lalu mengajukan ulang.",
            'tombol' => $kembali['label'],
            'link' => $kembali['url'],
        ]);
    }

    public function dokumen(Dokumen $dokumen): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($dokumen->path_file), 404);

        return Storage::disk('local')->response($dokumen->path_file, $dokumen->nama_file);
    }

    /**
     * Checklist di halaman detail: persetujuan[id_kegiatan][disetujui] dan
     * persetujuan[id_kegiatan][tag][kode]. Checkbox yang tidak dicentang tidak terkirim,
     * jadi penanda `persetujuan_dikirim` membedakan "tidak dicentang" dari "form lama".
     */
    private function persetujuanKegiatan(Request $request, PengajuanProfil $pengajuan): ?array
    {
        if (! $request->boolean('persetujuan_dikirim')) {
            return null;
        }

        $masukan = (array) $request->input('persetujuan', []);
        $hasil = [];
        foreach ($pengajuan->kegiatan()->with('kompetensi:kode_kompetensi')->get() as $k) {
            $isi = (array) ($masukan[$k->id_kegiatan] ?? []);
            $hasil[$k->id_kegiatan] = [
                'disetujui' => filter_var($isi['disetujui'] ?? false, FILTER_VALIDATE_BOOL),
                'tag' => $k->kompetensi->mapWithKeys(fn ($t) => [
                    $t->kode_kompetensi => filter_var($isi['tag'][$t->kode_kompetensi] ?? false, FILTER_VALIDATE_BOOL),
                ])->all(),
            ];
        }

        return $hasil;
    }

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
