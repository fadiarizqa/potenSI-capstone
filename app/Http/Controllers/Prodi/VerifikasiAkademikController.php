<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Peminatan;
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

        $dasar = Mahasiswa::query()
            ->when($cari !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('nama_lengkap', 'like', "%{$cari}%")
                ->orWhere('nim', 'like', "%{$cari}%")));

        $jumlah = (clone $dasar)->selectRaw('status_akademik, count(*) as total')->groupBy('status_akademik')->pluck('total', 'status_akademik');

        $mahasiswa = (clone $dasar)
            ->when($status, fn (Builder $q) => $q->where('status_akademik', $status))
            ->withCount(['nilaiRegistrasi as jumlah_mk' => fn ($q) => $q->where('sudah_diambil', true)])
            ->with('khsRegistrasi')
            ->orderByRaw('tanggal_pengajuan_akademik is null')
            ->orderBy($status === StatusPengajuan::Menunggu ? 'tanggal_pengajuan_akademik' : 'nama_lengkap')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('prodi.verifikasi-akademik.index', [
            'mahasiswa' => $mahasiswa,
            'jumlahPerStatus' => $jumlah,
            'totalSemua' => $jumlah->sum(),
            'statusAktif' => $status,
            'cari' => $cari,
        ]);
    }

    public function show(Mahasiswa $mahasiswa): View
    {
        $mahasiswa->load('khsRegistrasi');

        return view('prodi.verifikasi-akademik.show', [
            'mahasiswa' => $mahasiswa,
            'nilai' => $mahasiswa->nilaiRegistrasi()->get()->keyBy('kode_mk'),
            'peminatan' => Peminatan::terurut(['mataKuliah']),
        ]);
    }

    public function setujui(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $this->jalankan(fn () => $mahasiswa->setujuiAkademik($request->user()));

        return redirect()->route('prodi.verifikasi-akademik.show', $mahasiswa)->with('popup', [
            'judul' => 'Data akademik disetujui',
            'pesan' => "{$mahasiswa->nama_lengkap} sekarang bisa mengajukan profil karier untuk tes kecocokan job profile.",
            'tombol' => 'Kembali ke daftar',
            'link' => route('prodi.verifikasi-akademik.index'),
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

        return redirect()->route('prodi.verifikasi-akademik.show', $mahasiswa)->with('popup', [
            'judul' => 'Data akademik ditolak',
            'pesan' => "Catatan sudah dikirim ke {$mahasiswa->nama_lengkap}. Mahasiswa bisa memperbaikinya di halaman Profil.",
            'tombol' => 'Kembali ke daftar',
            'link' => route('prodi.verifikasi-akademik.index'),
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
