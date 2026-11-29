<?php

namespace App\Support;

use App\Enums\JenisDokumen;
use App\Models\Dokumen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\NilaiRegistrasi;
use App\Models\PengajuanProfil;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Data akademik mahasiswa: IPK & jumlah SKS (tabel mahasiswa), nilai MK + KHS.
 *
 * Diisi saat registrasi dan disimpan sebagai "data akademik terakhir" (tabel draft
 * nilai_registrasi & dokumen_registrasi). Saat pengajuan dibuat, salinKePengajuan()
 * menyalinnya ke nilai_mata_kuliah + dokumen KHS pengajuan itu. Saat resubmit,
 * mahasiswa boleh mengubahnya; perubahan masuk ke pengajuan DAN ke draft.
 */
class DataAkademik
{
    /**
     * Validasi input form akademik (ipk, sks_diambil, nilai[kode_mk], indeks[kode_mk], khs).
     *
     * @return array{ipk: float, sks_diambil: int, nilai: Collection<string, array{nilai_angka: int, indeks: string}>, khs: ?UploadedFile}
     */
    public static function validasi(Request $request, int $semester, bool $khsWajib): array
    {
        $data = $request->validate([
            'ipk' => ['required', 'numeric', 'between:0,4', 'decimal:0,2'],
            'sks_diambil' => ['required', 'integer', 'between:0,200'],
            'nilai' => ['nullable', 'array'],
            'nilai.*' => ['nullable', 'integer', 'between:0,100'],
            'indeks' => ['nullable', 'array'],
            'indeks.*' => ['nullable', Rule::in(config('potensi.daftar_indeks'))],
            'khs' => [$khsWajib ? 'required' : 'nullable', ...Dokumen::aturanFile()],
        ], [
            'khs.required' => 'Unggah KHS ('.Dokumen::labelAturan().').',
            'khs.max' => 'Ukuran KHS maksimal '.Dokumen::batasLabel().'.',
            'khs.mimes' => 'KHS harus berupa file '.strtoupper(implode('/', Dokumen::tipeDiizinkan())).'.',
            'khs.uploaded' => 'File KHS gagal diunggah ke server (kemungkinan melebihi batas ukuran). Coba file yang lebih kecil.',
            'nilai.*.between' => 'Nilai harus di antara 0–100.',
            'nilai.*.integer' => 'Nilai harus berupa angka bulat.',
            'indeks.*.in' => 'Indeks tidak valid.',
        ], [
            'ipk' => 'IPK',
            'sks_diambil' => 'jumlah SKS',
            'khs' => 'KHS',
        ]);

        $bisaDiambil = MataKuliah::all()->filter(fn (MataKuliah $mk) => $mk->sudahBisaDiambil($semester))->pluck('kode_mk')->all();

        return [
            'ipk' => (float) $data['ipk'],
            'sks_diambil' => (int) $data['sks_diambil'],
            'nilai' => self::pasanganNilaiIndeks($data, $bisaDiambil),
            'khs' => $request->file('khs'),
        ];
    }

    /**
     * Simpan IPK/SKS ke mahasiswa dan nilai ke draft. KHS baru (opsional) menggantikan draft lama.
     *
     * @param  Collection<string, array{nilai_angka: int, indeks: string}>  $nilai
     * @return list<string> path file lama yang boleh dihapus setelah transaksi berhasil
     */
    public static function simpanDraft(Mahasiswa $mahasiswa, float $ipk, int $sks, Collection $nilai, ?array $khs): array
    {
        $mahasiswa->update(['ipk' => $ipk, 'jumlah_sks' => $sks]);

        $mahasiswa->nilaiRegistrasi()->delete();
        NilaiRegistrasi::insert(MataKuliah::pluck('kode_mk')->map(fn (string $kode) => [
            'id_user' => $mahasiswa->id_user,
            'kode_mk' => $kode,
            'nilai_angka' => $nilai[$kode]['nilai_angka'] ?? null,
            'indeks' => $nilai[$kode]['indeks'] ?? null,
            'sudah_diambil' => isset($nilai[$kode]),
        ])->all());

        if (! $khs) {
            return [];
        }

        $lama = $mahasiswa->khsRegistrasi?->path_file;
        $mahasiswa->khsRegistrasi()->updateOrCreate(['id_user' => $mahasiswa->id_user], $khs);

        return $lama ? [$lama] : [];
    }

    /**
     * Salin draft (nilai + KHS) ke pengajuan. File KHS ikut disalin supaya setiap pengajuan
     * punya bukti sendiri walaupun draft diganti di kemudian hari.
     *
     * Hanya nilai MK peminatan pengajuan yang disalin (keputusan 29 Nov 2026): S_MK_k dihitung
     * dari "MK di pengajuan", dan MK peminatan yang belum diambil ikut sebagai n = 0.
     *
     * @param  list<string>  $fileBaru  path file yang dibuat (diisi untuk dibersihkan kalau gagal)
     */
    public static function salinKePengajuan(Mahasiswa $mahasiswa, PengajuanProfil $pengajuan, array &$fileBaru): void
    {
        $mkPeminatan = MataKuliah::where('kode_peminatan', $pengajuan->kode_peminatan)->pluck('kode_mk');
        $semuaNilai = $mahasiswa->nilaiRegistrasi()->get();
        $nilai = $semuaNilai->whereIn('kode_mk', $mkPeminatan)->values();
        $khs = $mahasiswa->khsRegistrasi;

        if ($semuaNilai->isEmpty() || ! $khs) {
            throw ValidationException::withMessages([
                'pengajuan' => 'Data akademik (nilai mata kuliah dan KHS) belum lengkap. Lengkapi data akademik sebelum mengajukan.',
            ]);
        }

        $pengajuan->nilaiMataKuliah()->delete();
        $pengajuan->nilaiMataKuliah()->createMany($nilai->map(fn (NilaiRegistrasi $n) => [
            'kode_mk' => $n->kode_mk,
            'nilai_angka' => $n->nilai_angka,
            'indeks' => $n->indeks,
            'sudah_diambil' => $n->sudah_diambil,
        ])->all());

        $tujuan = "pengajuan/{$pengajuan->id_pengajuan}/khs-".uniqid().'.'.($khs->tipe_file ?: 'pdf');
        Storage::disk('local')->copy($khs->path_file, $tujuan);
        $fileBaru[] = $tujuan;

        // KHS lama pengajuan ini (resubmit) diganti; file lamanya dihapus oleh pemanggil setelah commit.
        $pengajuan->dokumen()->where('jenis_dokumen', JenisDokumen::Khs)->delete();

        $pengajuan->dokumen()->create([
            'jenis_dokumen' => JenisDokumen::Khs,
            'nama_file' => $khs->nama_file,
            'path_file' => $tujuan,
            'ukuran_file' => $khs->ukuran_file,
            'tipe_file' => $khs->tipe_file,
            'tanggal_unggah' => $khs->tanggal_unggah ?? now(),
        ]);
    }

    /**
     * Nilai dan indeks harus diisi bersamaan; dua-duanya kosong = belum diambil.
     * MK yang belum bisa diambil (semester depan) diabaikan.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $bisaDiambil
     * @return Collection<string, array{nilai_angka: int, indeks: string}>
     */
    private static function pasanganNilaiIndeks(array $data, array $bisaDiambil): Collection
    {
        $kosong = fn ($value) => $value === null || $value === '';
        $errors = [];
        $hasil = collect();

        foreach ($bisaDiambil as $kode) {
            $nilai = $data['nilai'][$kode] ?? null;
            $indeks = $data['indeks'][$kode] ?? null;

            if ($kosong($nilai) && $kosong($indeks)) {
                continue;
            }

            if ($kosong($nilai)) {
                $errors["nilai.{$kode}"] = 'Isi nilai untuk indeks yang dipilih.';
            } elseif ($kosong($indeks)) {
                $errors["indeks.{$kode}"] = 'Pilih indeks untuk nilai ini.';
            } else {
                $hasil[$kode] = ['nilai_angka' => (int) $nilai, 'indeks' => $indeks];
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $hasil;
    }
}
