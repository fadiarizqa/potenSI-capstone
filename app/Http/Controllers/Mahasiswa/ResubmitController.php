<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Concerns\ValidasiKegiatan;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\KegiatanNonAkademik;
use App\Models\Peminatan;
use App\Models\PengajuanProfil;
use App\Support\DataAkademik;
use App\Support\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * Resubmit pengajuan yang DITOLAK: semua data boleh diubah (peminatan, job profile,
 * IPK/SKS/nilai/KHS, kegiatan). Nomor pengajuan tetap; status kembali MENUNGGU_VERIFIKASI.
 */
class ResubmitController extends Controller
{
    use ValidasiKegiatan;

    public function form(Request $request, int $nomor): View|RedirectResponse
    {
        $pengajuan = $this->pengajuanDitolak($request, $nomor);
        if ($pengajuan instanceof RedirectResponse) {
            return $pengajuan;
        }

        $mahasiswa = $this->mahasiswa($request);
        $peminatan = Peminatan::terurut(['jobProfiles', 'mataKuliah']);
        $pengajuan->load(['kegiatan.kompetensi', 'kegiatan.dokumen', 'nilaiMataKuliah']);

        return view('mahasiswa.status-verifikasi.resubmit', [
            ...$this->dataFormKegiatan(),
            'pengajuan' => $pengajuan,
            'mahasiswa' => $mahasiswa,
            'peminatan' => $peminatan,
            'jobPerPeminatan' => ProfilKarierController::jobPerPeminatan($peminatan),
            'semester' => $mahasiswa->angkatan ? Semester::berjalan($mahasiswa->angkatan) : 8,
            // Draft akademik (semua MK) + nilai pengajuan di atasnya. Pengajuan hanya menyimpan MK
            // peminatannya, jadi tanpa draft nilai MK peminatan lain akan terhapus saat disimpan.
            'nilai' => $mahasiswa->nilaiRegistrasi()->get()->keyBy('kode_mk')->toBase()
                ->merge($pengajuan->nilaiMataKuliah->keyBy('kode_mk')->toBase()),
            'khs' => $pengajuan->khs(),
            // Isi awal form: kegiatan yang sudah ada (kunci "e{id}"), atau input sebelumnya kalau validasi gagal.
            'blok' => old('kegiatan', $pengajuan->kegiatan->mapWithKeys(fn (KegiatanNonAkademik $k) => ["e{$k->id_kegiatan}" => $this->isianKegiatan($k)])->all()),
            'buktiLama' => $pengajuan->kegiatan->mapWithKeys(fn (KegiatanNonAkademik $k) => [
                $k->id_kegiatan => $k->dokumen ? ['nama' => $k->dokumen->nama_file, 'ukuran' => $k->dokumen->ukuranLabel()] : null,
            ]),
        ]);
    }

    public function simpan(Request $request, int $nomor): RedirectResponse
    {
        $pengajuan = $this->pengajuanDitolak($request, $nomor);
        if ($pengajuan instanceof RedirectResponse) {
            return $pengajuan;
        }

        $mahasiswa = $this->mahasiswa($request);

        $profil = $request->validate(ProfilKarierController::aturanProfil($request), [
            'id_job_profile.exists' => 'Job profile tidak sesuai dengan peminatan yang dipilih.',
        ], ['kode_peminatan' => 'peminatan', 'id_job_profile' => 'job profile']);

        $akademik = DataAkademik::validasi($request, $mahasiswa->angkatan ? Semester::berjalan($mahasiswa->angkatan) : 8, khsWajib: false);
        $kegiatan = $this->validasiKegiatan($request, $pengajuan->kegiatan->pluck('id_kegiatan')->all());

        $fileBaru = [];  // file yang baru disimpan (dihapus lagi kalau gagal)
        $fileLama = [];  // file lama yang dihapus setelah berhasil

        try {
            DB::transaction(function () use ($pengajuan, $mahasiswa, $profil, $akademik, $kegiatan, &$fileBaru, &$fileLama) {
                $pengajuan->update($profil);

                $khs = $akademik['khs'] ? Dokumen::upload($akademik['khs'], 'khs-registrasi') : null;
                if ($khs) {
                    $fileBaru[] = $khs['path_file'];
                }
                $fileLama = [...$fileLama, ...DataAkademik::simpanDraft($mahasiswa, $akademik['ipk'], $akademik['sks_diambil'], $akademik['nilai'], $khs)];

                $khsLama = $pengajuan->khs()?->path_file;
                DataAkademik::salinKePengajuan($mahasiswa, $pengajuan, $fileBaru);
                if ($khsLama) {
                    $fileLama[] = $khsLama;
                }

                // Kegiatan lama yang tidak dikirim lagi = dihapus mahasiswa (dokumen ikut terhapus lewat cascade).
                $dipertahankan = array_filter(array_column($kegiatan, 'id'));
                $dibuang = $pengajuan->kegiatan()->whereNotIn('id_kegiatan', $dipertahankan)->with('dokumen')->get();
                $fileLama = [...$fileLama, ...$dibuang->pluck('dokumen.path_file')->filter()->all()];
                KegiatanNonAkademik::whereIn('id_kegiatan', $dibuang->pluck('id_kegiatan'))->delete();

                foreach ($kegiatan as $k) {
                    $this->simpanKegiatan($pengajuan, $k, $fileBaru, $fileLama);
                }

                $pengajuan->resubmit();
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($fileBaru);

            throw $e;
        }

        Storage::disk('local')->delete($fileLama);

        return redirect()->route('mahasiswa.status-verifikasi.show', $pengajuan->nomor_pengajuan)->with('popup', [
            'judul' => 'Pengajuan berhasil dikirim ulang',
            'pesan' => 'Perbaikan datamu akan diverifikasi Prodi. Pantau hasilnya di halaman Status Verifikasi.',
            'tombol' => 'Lihat status',
            'tombolKedua' => 'Ke Dashboard',
            'linkKedua' => route('mahasiswa.dashboard'),
        ]);
    }

    /** Pengajuan milik mahasiswa ini yang berstatus DITOLAK; selain itu kembali ke detail dengan pesan. */
    private function pengajuanDitolak(Request $request, int $nomor): PengajuanProfil|RedirectResponse
    {
        $pengajuan = $this->mahasiswa($request)->pengajuan()->where('nomor_pengajuan', $nomor)->with('kegiatan')->firstOrFail();

        if ($pengajuan->status !== StatusPengajuan::Ditolak) {
            return redirect()->route('mahasiswa.status-verifikasi.show', $nomor)
                ->withErrors(['resubmit' => 'Hanya pengajuan yang ditolak yang bisa diajukan ulang.']);
        }

        return $pengajuan;
    }
}
