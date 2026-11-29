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

class DataAkademik
{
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
