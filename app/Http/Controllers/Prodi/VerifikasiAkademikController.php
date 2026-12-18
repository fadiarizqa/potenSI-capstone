<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Peminatan;
use App\Support\AsalHalaman;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Catatan persiapan UAT no. 2: Prodi memverifikasi data akademik (indeks, SKS, KHS) sebelum mahasiswa boleh mengajukan. */
class VerifikasiAkademikController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): View
    {
        $semua = $request->query('status') === 'semua';
        $status = $semua ? null : (StatusPengajuan::tryFrom((string) $request->query('status')) ?? StatusPengajuan::Menunggu);
        $cari = trim((string) $request->query('q'));
        $angkatan = $request->integer('angkatan') ?: null;
        $urutan = array_key_exists((string) $request->query('urutan'), ApprovalController::URUTAN) ? $request->query('urutan') : 'terbaru';

        $dasar = Mahasiswa::query()
            ->when($cari !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('nama_lengkap', 'like', "%{$cari}%")
                ->orWhere('nim', 'like', "%{$cari}%")))
            ->when($angkatan, fn (Builder $q) => $q->where('angkatan', $angkatan));

        $jumlah = (clone $dasar)->selectRaw('status_akademik, count(*) as total')->groupBy('status_akademik')->pluck('total', 'status_akademik');

        $mahasiswa = (clone $dasar)
            ->when($status, fn (Builder $q) => $q->where('status_akademik', $status))
            ->withCount(['nilaiRegistrasi as jumlah_mk' => fn ($q) => $q->where('sudah_diambil', true)])
            ->with('khsRegistrasi')
            ->when($urutan !== 'nama', fn (Builder $q) => $q->orderByRaw('tanggal_pengajuan_akademik is null')
                ->orderBy('tanggal_pengajuan_akademik', $urutan === 'terlama' ? 'asc' : 'desc'))
            ->orderBy('nama_lengkap')
            ->orderBy('id_user')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('prodi.verifikasi-akademik.index', [
            'mahasiswa' => $mahasiswa,
            'jumlahPerStatus' => $jumlah,
            'totalSemua' => $jumlah->sum(),
            'statusAktif' => $status,
            'cari' => $cari,
            'filter' => compact('angkatan', 'urutan'),
            'pilihanAngkatan' => range(config('potensi.angkatan.dari'), config('potensi.angkatan.sampai')),
            'pilihanUrutan' => ApprovalController::URUTAN,
        ]);
    }

    public function show(Request $request, Mahasiswa $mahasiswa): View
    {
        $mahasiswa->load('khsRegistrasi');

        return view('prodi.verifikasi-akademik.show', [
            'mahasiswa' => $mahasiswa,
            'nilai' => $mahasiswa->nilaiRegistrasi()->get()->keyBy('kode_mk'),
            'peminatan' => Peminatan::terurut(['mataKuliah']),
            'kembali' => AsalHalaman::untukDetail($request, $mahasiswa, 'prodi.verifikasi-akademik.index', 'Approval Akademik'),
        ]);
    }

    public function setujui(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $this->jalankan(fn () => $mahasiswa->setujuiAkademik($request->user()));

        $kembali = AsalHalaman::untukDetail($request, $mahasiswa, 'prodi.verifikasi-akademik.index', 'daftar');

        return redirect()->route('prodi.verifikasi-akademik.show', [$mahasiswa, ...$kembali['query']])->with('popup', [
            'judul' => 'Data akademik disetujui',
            'pesan' => "{$mahasiswa->nama_lengkap} sekarang bisa mengajukan profil karier untuk tes kecocokan job profile.",
            'tombol' => $kembali['label'],
            'link' => $kembali['url'],
        ]);
    }

    public function tolak(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        if (! $mahasiswa->akademikMenunggu()) {
            throw ValidationException::withMessages([
                'akademik' => "Data akademik ini sudah {$mahasiswa->status_akademik->label()}, jadi tidak bisa diubah lagi.",
            ]);
        }

        $data = $request->validateWithBag('tolak', [
            'catatan_akademik' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'catatan_akademik.required' => 'Catatan wajib diisi supaya mahasiswa tahu apa yang perlu diperbaiki.',
            'catatan_akademik.min' => 'Catatan minimal 10 karakter.',
        ]);

        $this->jalankan(fn () => $mahasiswa->tolakAkademik($request->user(), $data['catatan_akademik']));

        $kembali = AsalHalaman::untukDetail($request, $mahasiswa, 'prodi.verifikasi-akademik.index', 'daftar');

        return redirect()->route('prodi.verifikasi-akademik.show', [$mahasiswa, ...$kembali['query']])->with('popup', [
            'judul' => 'Data akademik ditolak',
            'pesan' => "Catatan sudah dikirim ke {$mahasiswa->nama_lengkap}. Mahasiswa bisa memperbaikinya di halaman Profil.",
            'tombol' => $kembali['label'],
            'link' => $kembali['url'],
        ]);
    }

    public function khs(Mahasiswa $mahasiswa): StreamedResponse
    {
        $khs = $mahasiswa->khsRegistrasi;
        abort_unless($khs && Storage::disk('local')->exists($khs->path_file), 404);

        return Storage::disk('local')->response($khs->path_file, $khs->nama_file);
    }

    private function jalankan(callable $aksi): void
    {
        try {
            $aksi();
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['akademik' => $e->getMessage()]);
        }
    }
}
