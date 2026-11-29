<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\KategoriKegiatan;
use App\Enums\StatusPengajuan;
use App\Http\Controllers\Concerns\ValidasiKegiatan;
use App\Http\Controllers\Controller;
use App\Models\Peminatan;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Models\User;
use App\Support\Semester;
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

/**
 * Profil Karier: 3 langkah pengisian data yang menghasilkan satu Pengajuan.
 *   1. Profil & peminatan  (disimpan sementara di session)
 *   2. Akademik            (hanya menampilkan nilai & KHS dari registrasi)
 *   3. Non-akademik        (kegiatan + bukti; Submit menyimpan Pengajuan)
 */
class ProfilKarierController extends Controller
{
    use ValidasiKegiatan;

    private const SESSION_KEY = 'profil_karier.draft';

    /* ---------- Langkah 1: Profil & peminatan ---------- */

    public function profil(Request $request): View
    {
        $user = $request->user();
        $terakhir = $user->pengajuan()->first();
        $draft = $request->session()->get(self::SESSION_KEY, [
            'peminatan_id' => $terakhir?->peminatan_id,
            'job_profile_id' => $terakhir?->job_profile_id,
        ]);

        $peminatan = Peminatan::with('jobProfiles')->orderBy('urutan')->get();

        return view('mahasiswa.profil-karier.profil', [
            'user' => $user,
            'draft' => $draft,
            'peminatan' => $peminatan,
            'jobPerPeminatan' => $peminatan->mapWithKeys(fn ($p) => [
                $p->id => $p->jobProfiles->map(fn ($j) => ['id' => $j->id, 'nama' => $j->nama])->values(),
            ]),
            'menunggu' => $this->pengajuanMenunggu($user),
        ]);
    }

    public function simpanProfil(Request $request): RedirectResponse
    {
        $this->tolakJikaMasihMenunggu($request->user());

        $data = $request->validate([
            'peminatan_id' => ['required', 'integer', Rule::exists('peminatan', 'id')],
            'job_profile_id' => [
                'required', 'integer',
                // Job profile harus milik peminatan yang dipilih.
                Rule::exists('job_profiles', 'id')->where('peminatan_id', (int) $request->input('peminatan_id')),
            ],
        ], [
            'job_profile_id.exists' => 'Job profile tidak sesuai dengan peminatan yang dipilih.',
        ], [
            'peminatan_id' => 'peminatan',
            'job_profile_id' => 'job profile',
        ]);

        $request->session()->put(self::SESSION_KEY, $data);

        return redirect()->route('mahasiswa.profil-karier.akademik');
    }

    /* ---------- Langkah 2: Akademik (read-only) ---------- */

    public function akademik(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->route('mahasiswa.profil-karier.profil');
        }

        $user = $request->user()->load('dataAkademik');

        return view('mahasiswa.profil-karier.akademik', [
            'dataAkademik' => $user->dataAkademik,
            'nilai' => $user->nilaiMataKuliah()->get()->keyBy('mata_kuliah_id'),
            'peminatan' => Peminatan::with('mataKuliah')->orderBy('urutan')->get(),
            'semester' => $user->angkatan ? Semester::berjalan($user->angkatan) : 8,
            'peminatanTerpilih' => (int) $request->session()->get(self::SESSION_KEY.'.peminatan_id'),
        ]);
    }

    /** Lihat file KHS milik sendiri (disimpan di storage privat). */
    public function khs(Request $request): StreamedResponse
    {
        $data = $request->user()->dataAkademik;
        abort_unless($data && Storage::disk('local')->exists($data->khs_path), 404);

        return Storage::disk('local')->response($data->khs_path, $data->khs_nama_file);
    }

    /* ---------- Langkah 3: Non-akademik ---------- */

    public function nonAkademik(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has(self::SESSION_KEY)) {
            return redirect()->route('mahasiswa.profil-karier.profil');
        }

        return view('mahasiswa.profil-karier.non-akademik', [
            'kategori' => KategoriKegiatan::cases(),
            'hardSkill' => Skill::jenis(Skill::HARD)->get(['id', 'nama']),
            'softSkill' => Skill::jenis(Skill::SOFT)->get(['id', 'nama']),
            'skor' => SkorKegiatan::ringkasanPerKategori(old('kegiatan', [])),
            'maksPendukung' => self::MAKS_PENDUKUNG,
            'menunggu' => $this->pengajuanMenunggu($request->user()),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $draft = $request->session()->get(self::SESSION_KEY);
        if (! $draft) {
            return redirect()->route('mahasiswa.profil-karier.profil');
        }

        $user = $request->user();
        $this->tolakJikaMasihMenunggu($user);

        $kegiatan = $this->validasiKegiatan($request);

        $tersimpan = [];
        try {
            $pengajuan = DB::transaction(function () use ($user, $draft, $kegiatan, &$tersimpan) {
                $pengajuan = $user->pengajuan()->create([
                    'nomor' => ($user->pengajuan()->max('nomor') ?? 0) + 1,
                    'peminatan_id' => $draft['peminatan_id'],
                    'job_profile_id' => $draft['job_profile_id'],
                    'status' => StatusPengajuan::Menunggu,
                ]);

                foreach (array_values($kegiatan) as $urutan => $k) {
                    $file = $k['bukti'];
                    $tersimpan[] = $path = $file->store("bukti-kegiatan/{$pengajuan->id}", 'local');

                    $pengajuan->kegiatan()->create([
                        ...$this->kolomKegiatan($k, $urutan + 1),
                        'bukti_path' => $path,
                        'bukti_nama_file' => $file->getClientOriginalName(),
                        'bukti_ukuran' => $file->getSize(),
                    ]);
                }

                return $pengajuan;
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan file bukti yatim kalau penyimpanan gagal.
            Storage::disk('local')->delete($tersimpan);

            throw $e;
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('mahasiswa.dashboard')->with('popup', [
            'judul' => 'Pengajuan berhasil dikirim',
            'pesan' => "Pengajuan #{$pengajuan->nomor} sedang menunggu verifikasi Prodi. Kamu akan melihat hasilnya di Status Verifikasi.",
            'tombol' => 'Kembali ke dashboard',
        ]);
    }

    /* ---------- Bantuan ---------- */

    private function pengajuanMenunggu(User $user): ?Pengajuan
    {
        return $user->pengajuan()->where('status', StatusPengajuan::Menunggu)->first();
    }

    /** Satu mahasiswa hanya boleh punya satu pengajuan yang menunggu verifikasi. */
    private function tolakJikaMasihMenunggu(User $user): void
    {
        if ($menunggu = $this->pengajuanMenunggu($user)) {
            throw ValidationException::withMessages([
                'pengajuan' => "Pengajuan #{$menunggu->nomor} masih menunggu verifikasi Prodi. Tunggu hasilnya sebelum mengirim pengajuan baru.",
            ]);
        }
    }
}
