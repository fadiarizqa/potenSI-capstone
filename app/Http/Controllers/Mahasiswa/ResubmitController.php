<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\KategoriKegiatan;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Concerns\ValidasiKegiatan;
use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Peminatan;
use App\Models\Pengajuan;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * Resubmit pengajuan yang DITOLAK: memperbarui pengajuan yang sama (nomor tetap),
 * lalu statusnya kembali "Menunggu" dan catatan Prodi dikosongkan.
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

        $user = $request->user()->load('dataAkademik');
        $peminatan = Peminatan::with(['jobProfiles', 'mataKuliah'])->orderBy('urutan')->get();

        return view('mahasiswa.status-verifikasi.resubmit', [
            'pengajuan' => $pengajuan,
            'user' => $user,
            'peminatan' => $peminatan,
            'jobPerPeminatan' => $peminatan->mapWithKeys(fn ($p) => [
                $p->id => $p->jobProfiles->map(fn ($j) => ['id' => $j->id, 'nama' => $j->nama])->values(),
            ]),
            'dataAkademik' => $user->dataAkademik,
            'nilai' => $user->nilaiMataKuliah()->get()->keyBy('mata_kuliah_id'),
            // Isi awal form: kegiatan yang sudah ada (kunci "e{id}"), atau input sebelumnya kalau validasi gagal.
            'blok' => old('kegiatan', $pengajuan->kegiatan->mapWithKeys(fn (Kegiatan $k) => ["e{$k->id}" => [
                'id' => $k->id,
                'kategori' => $k->kategori->value,
                'nama' => $k->nama,
                'penyelenggara' => $k->penyelenggara,
                'tanggal_mulai' => $k->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $k->tanggal_selesai?->toDateString(),
                'hard_utama' => $k->hard_skill_utama_id,
                'soft_utama' => $k->soft_skill_utama_id,
                'hard_pendukung' => $k->hard_skill_pendukung ?? [],
                'soft_pendukung' => $k->soft_skill_pendukung ?? [],
            ]])->all()),
            'buktiLama' => $pengajuan->kegiatan->mapWithKeys(fn (Kegiatan $k) => [$k->id => ['nama' => $k->bukti_nama_file, 'ukuran' => $k->ukuranBukti()]]),
            'kategori' => KategoriKegiatan::cases(),
            'hardSkill' => Skill::jenis(Skill::HARD)->get(['id', 'nama']),
            'softSkill' => Skill::jenis(Skill::SOFT)->get(['id', 'nama']),
            'maksPendukung' => self::MAKS_PENDUKUNG,
        ]);
    }

    public function simpan(Request $request, int $nomor): RedirectResponse
    {
        $pengajuan = $this->pengajuanDitolak($request, $nomor);
        if ($pengajuan instanceof RedirectResponse) {
            return $pengajuan;
        }

        $profil = $request->validate([
            'peminatan_id' => ['required', 'integer', Rule::exists('peminatan', 'id')],
            'job_profile_id' => ['required', 'integer', Rule::exists('job_profiles', 'id')->where('peminatan_id', (int) $request->input('peminatan_id'))],
        ], ['job_profile_id.exists' => 'Job profile tidak sesuai dengan peminatan yang dipilih.'], ['peminatan_id' => 'peminatan', 'job_profile_id' => 'job profile']);

        $kegiatan = $this->validasiKegiatan($request, $pengajuan->kegiatan->pluck('id')->all());

        $baru = [];   // file yang baru disimpan (dihapus lagi kalau gagal)
        $hapus = [];  // file lama yang dihapus setelah berhasil

        try {
            DB::transaction(function () use ($pengajuan, $profil, $kegiatan, &$baru, &$hapus) {
                $pengajuan->update([
                    ...$profil,
                    'status' => StatusPengajuan::Menunggu,
                    'catatan_prodi' => null,
                    'diverifikasi_at' => null,
                    'diverifikasi_oleh' => null,
                ]);

                // Kegiatan lama yang tidak dikirim lagi = dihapus mahasiswa.
                $dipertahankan = array_filter(array_column($kegiatan, 'id'));
                $dibuang = $pengajuan->kegiatan()->whereNotIn('id', $dipertahankan)->get();
                $hapus = $dibuang->pluck('bukti_path')->all();
                $pengajuan->kegiatan()->whereIn('id', $dibuang->pluck('id'))->delete();

                foreach (array_values($kegiatan) as $i => $k) {
                    $kolom = $this->kolomKegiatan($k, $i + 1);

                    if ($file = $k['bukti'] ?? null) {
                        $baru[] = $path = $file->store("bukti-kegiatan/{$pengajuan->id}", 'local');
                        $kolom += ['bukti_path' => $path, 'bukti_nama_file' => $file->getClientOriginalName(), 'bukti_ukuran' => $file->getSize()];
                    }

                    if (! empty($k['id'])) {
                        $lama = $pengajuan->kegiatan()->findOrFail($k['id']);
                        if (isset($kolom['bukti_path'])) {
                            $hapus[] = $lama->bukti_path;
                        }
                        $lama->update($kolom);
                    } else {
                        $pengajuan->kegiatan()->create($kolom);
                    }
                }
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($baru);

            throw $e;
        }

        Storage::disk('local')->delete($hapus);

        return redirect()->route('mahasiswa.status-verifikasi.show', $pengajuan->nomor)->with('popup', [
            'judul' => 'Pengajuan berhasil dikirim ulang',
            'pesan' => 'Perbaikan datamu akan diverifikasi Prodi. Pantau hasilnya di halaman Status Verifikasi.',
            'tombol' => 'Lihat status',
            'tombolKedua' => 'Ke Dashboard',
            'linkKedua' => route('mahasiswa.dashboard'),
        ]);
    }

    /** Pengajuan milik mahasiswa ini yang berstatus Ditolak; selain itu kembali ke detail dengan pesan. */
    private function pengajuanDitolak(Request $request, int $nomor): Pengajuan|RedirectResponse
    {
        $user = $request->user();
        $pengajuan = $user->pengajuan()->where('nomor', $nomor)->with('kegiatan')->firstOrFail();

        if ($pengajuan->status !== StatusPengajuan::Ditolak) {
            return redirect()->route('mahasiswa.status-verifikasi.show', $nomor)
                ->withErrors(['resubmit' => 'Hanya pengajuan yang ditolak yang bisa diajukan ulang.']);
        }

        if ($lain = $user->pengajuan()->where('status', StatusPengajuan::Menunggu)->first()) {
            return redirect()->route('mahasiswa.status-verifikasi.show', $nomor)
                ->withErrors(['resubmit' => "Pengajuan #{$lain->nomor} masih menunggu verifikasi. Tunggu hasilnya sebelum mengajukan ulang."]);
        }

        return $pengajuan;
    }
}
