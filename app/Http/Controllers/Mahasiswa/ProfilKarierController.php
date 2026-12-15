<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Concerns\ValidasiKegiatan;
use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Peminatan;
use App\Support\DataAkademik;
use App\Support\SkorKegiatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfilKarierController extends Controller
{
    use ValidasiKegiatan;

    private const SESSION_KEY = 'profil_karier.draft';

    public function profil(Request $request): View
    {
        $mahasiswa = $this->mahasiswa($request);
        $terakhir = $mahasiswa->pengajuan()->first();
        $draft = $request->session()->get(self::SESSION_KEY, [
            'kode_peminatan' => $terakhir?->kode_peminatan,
            'id_job_profile' => $terakhir?->id_job_profile,
        ]);

        $peminatan = Peminatan::terurut(['jobProfiles']);

        return view('mahasiswa.profil-karier.profil', [
            'mahasiswa' => $mahasiswa,
            'draft' => $draft,
            'peminatan' => $peminatan,
            'jobPerPeminatan' => self::jobPerPeminatan($peminatan),
            'menunggu' => $mahasiswa->pengajuanPenghalang(),
        ]);
    }

    public function simpanProfil(Request $request): RedirectResponse
    {
        $this->tolakJikaTidakBolehSubmit($this->mahasiswa($request));

        $data = $request->validate(self::aturanProfil($request), [
            'id_job_profile.exists' => 'Job profile tidak sesuai dengan peminatan yang dipilih.',
        ], [
            'kode_peminatan' => 'peminatan',
            'id_job_profile' => 'job profile',
        ]);

        $request->session()->put(self::SESSION_KEY, $data);

        return redirect()->route('mahasiswa.profil-karier.akademik');
    }

    public function akademik(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->route('mahasiswa.profil-karier.profil');
        }

        $mahasiswa = $this->mahasiswa($request)->load('khsRegistrasi');

        return view('mahasiswa.profil-karier.akademik', [
            'mahasiswa' => $mahasiswa,
            'khs' => $mahasiswa->khsRegistrasi,
            'nilai' => $mahasiswa->nilaiRegistrasi()->get()->keyBy('kode_mk'),
            'peminatan' => Peminatan::terurut(['mataKuliah']),
            'peminatanTerpilih' => $request->session()->get(self::SESSION_KEY.'.kode_peminatan'),
        ]);
    }

    public function khs(Request $request): StreamedResponse
    {
        $khs = $this->mahasiswa($request)->khsRegistrasi;
        abort_unless($khs && Storage::disk('local')->exists($khs->path_file), 404);

        return Storage::disk('local')->response($khs->path_file, $khs->nama_file);
    }

    public function nonAkademik(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->route('mahasiswa.profil-karier.profil');
        }

        $form = $this->dataFormKegiatan();

        return view('mahasiswa.profil-karier.non-akademik', [
            ...$form,
            'skor' => SkorKegiatan::ringkasanPerKategori($form['kategori'], old('kegiatan', [])),
            'mahasiswa' => $this->mahasiswa($request),
            'menunggu' => $this->mahasiswa($request)->pengajuanPenghalang(),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $draft = $request->session()->get(self::SESSION_KEY);
        if (! $draft) {
            return redirect()->route('mahasiswa.profil-karier.profil');
        }

        $mahasiswa = $this->mahasiswa($request);
        $this->tolakJikaTidakBolehSubmit($mahasiswa);

        $kegiatan = $this->validasiKegiatan($request);

        $fileBaru = [];
        $fileLama = [];
        try {
            $pengajuan = DB::transaction(function () use ($mahasiswa, $draft, $kegiatan, &$fileBaru, &$fileLama) {
                $pengajuan = $mahasiswa->pengajuan()->create([
                    'nomor_pengajuan' => $mahasiswa->nomorPengajuanBerikutnya(),
                    'kode_peminatan' => $draft['kode_peminatan'],
                    'id_job_profile' => $draft['id_job_profile'],
                    'tanggal_pengajuan' => now(),
                    'status' => StatusPengajuan::Menunggu,
                ]);

                DataAkademik::salinKePengajuan($mahasiswa, $pengajuan, $fileBaru);

                foreach ($kegiatan as $k) {
                    $this->simpanKegiatan($pengajuan, $k, $fileBaru, $fileLama);
                }

                return $pengajuan;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($fileBaru);

            throw $e;
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('mahasiswa.profil-karier.profil')->with('popup', [
            'judul' => 'Pengajuan berhasil dikirim',
            'pesan' => "Pengajuan #{$pengajuan->nomor_pengajuan} sedang menunggu verifikasi Prodi. Kamu akan melihat hasilnya di Status Verifikasi.",
            'tombol' => 'Tutup',
            'tombolKedua' => 'Lihat status',
            'linkKedua' => route('mahasiswa.status-verifikasi.show', $pengajuan->nomor_pengajuan),
        ]);
    }

    /** Catatan persiapan UAT no. 2: tes kecocokan job profile hanya memakai data akademik yang sudah disetujui Prodi. */
    public static function tolakJikaAkademikBelumDisetujui(Mahasiswa $mahasiswa): void
    {
        if ($mahasiswa->akademikTerverifikasi()) {
            return;
        }

        throw ValidationException::withMessages([
            'pengajuan' => self::pesanAkademik($mahasiswa),
        ]);
    }

    public static function pesanAkademik(Mahasiswa $mahasiswa): ?string
    {
        return match (true) {
            $mahasiswa->akademikTerverifikasi() => null,
            $mahasiswa->akademikMenunggu() => 'Data akademikmu masih menunggu verifikasi Prodi. Kamu bisa mengajukan profil karier setelah data akademik disetujui.',
            default => 'Data akademikmu ditolak Prodi. Perbaiki di halaman Profil, lalu tunggu persetujuan Prodi sebelum mengajukan.',
        };
    }

    public static function aturanProfil(Request $request): array
    {
        return [
            'kode_peminatan' => ['required', 'string', Rule::exists('peminatan', 'kode_peminatan')],
            'id_job_profile' => ['required', 'integer', Rule::exists('job_profile', 'id_job_profile')->where('kode_peminatan', (string) $request->input('kode_peminatan'))],
        ];
    }

    public static function jobPerPeminatan($peminatan)
    {
        return $peminatan->mapWithKeys(fn (Peminatan $p) => [
            $p->kode_peminatan => $p->jobProfiles->map(fn ($j) => ['id' => $j->id_job_profile, 'nama' => $j->nama_job_profile])->values(),
        ]);
    }

    private function tolakJikaTidakBolehSubmit(Mahasiswa $mahasiswa): void
    {
        self::tolakJikaAkademikBelumDisetujui($mahasiswa);

        if ($mahasiswa->canSubmit()) {
            return;
        }

        $p = $mahasiswa->pengajuanPenghalang();

        throw ValidationException::withMessages([
            'pengajuan' => $p->masihMenunggu()
                ? "Pengajuan #{$p->nomor_pengajuan} masih menunggu verifikasi Prodi. Tunggu hasilnya sebelum mengirim pengajuan baru."
                : "Pengajuan #{$p->nomor_pengajuan} ditolak Prodi. Perbaiki lewat Resubmit di halaman Status Verifikasi.",
        ]);
    }
}
