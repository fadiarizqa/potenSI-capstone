<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Peminatan;
use App\Support\DataAkademik;
use App\Support\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * Halaman Profil Saya (catatan persiapan UAT no. 3): identitas mahasiswa dan data akademik.
 * Data akademik diperbarui di sini secara berkala, lalu diverifikasi Prodi.
 */
class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        $mahasiswa = $this->mahasiswa($request)->load('khsRegistrasi');

        return view('mahasiswa.profil.index', [
            'mahasiswa' => $mahasiswa,
            'nilai' => $mahasiswa->nilaiRegistrasi()->get()->keyBy('kode_mk'),
            'peminatan' => Peminatan::terurut(['mataKuliah']),
        ]);
    }

    public function editAkademik(Request $request): View
    {
        $mahasiswa = $this->mahasiswa($request)->load('khsRegistrasi');

        return view('mahasiswa.profil.akademik', [
            'mahasiswa' => $mahasiswa,
            'nilai' => $mahasiswa->nilaiRegistrasi()->get()->keyBy('kode_mk'),
            'peminatan' => Peminatan::terurut(['mataKuliah']),
            'semester' => $this->semester($mahasiswa->angkatan),
        ]);
    }

    public function simpanAkademik(Request $request): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);
        $data = DataAkademik::validasi($request, $this->semester($mahasiswa->angkatan), adaKhsLama: $mahasiswa->khsRegistrasi()->exists());

        $khs = $data['khs'] ? Dokumen::upload($data['khs'], 'khs-registrasi') : null;

        try {
            $fileLama = DB::transaction(function () use ($mahasiswa, $data, $khs) {
                $lama = DataAkademik::simpanDraft($mahasiswa, $data['ipk'], $data['sks_diambil'], $data['nilai'], $khs);
                $mahasiswa->ajukanAkademik();

                return $lama;
            });
        } catch (Throwable $e) {
            if ($khs) {
                Storage::disk('local')->delete($khs['path_file']);
            }

            throw $e;
        }

        Storage::disk('local')->delete($fileLama);

        return redirect()->route('mahasiswa.profil')->with('popup', [
            'judul' => 'Data akademik dikirim',
            'pesan' => 'Data akademikmu sedang menunggu verifikasi Prodi. Setelah disetujui, kamu bisa mengajukan profil karier untuk tes kecocokan job profile.',
            'tombol' => 'Tutup',
        ]);
    }

    private function semester(?int $angkatan): int
    {
        return $angkatan ? Semester::berjalan($angkatan) : 8;
    }
}
