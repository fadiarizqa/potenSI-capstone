<?php

namespace App\Support;

use App\Enums\JenisDokumen;
use App\Models\Dokumen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\NilaiRegistrasi;
use App\Models\PengajuanProfil;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DataAkademik
{
    /**
     * $adaKhsLama: KHS yang sudah tersimpan boleh dipakai lagi (resubmit), jadi unggahan baru tidak wajib.
     * KHS wajib hanya kalau ada mata kuliah yang diisi indeksnya; mahasiswa baru belum punya KHS.
     * Catatan persiapan UAT no. 1: KHS hanya memuat indeks (huruf), jadi nilai angka tidak diminta lagi.
     * Catatan persiapan UAT lanjutan no. 2: jumlah SKS tidak diisi manual, tetapi dihitung dari SKS
     * mata kuliah yang diisi indeksnya (sama seperti IPK). Nilai sks_diambil dari form diabaikan.
     */
    public static function validasi(Request $request, int $semester, bool $adaKhsLama = false): array
    {
        $data = $request->validate([
            'indeks' => ['nullable', 'array'],
            'indeks.*' => ['nullable', Rule::in(config('potensi.daftar_indeks'))],
            'khs' => ['nullable', ...Dokumen::aturanFile()],
        ], [
            'khs.max' => 'Ukuran KHS maksimal '.Dokumen::batasLabel().'.',
            'khs.mimes' => 'KHS harus berupa file '.strtoupper(implode('/', Dokumen::tipeDiizinkan())).'.',
            'khs.uploaded' => 'File KHS gagal diunggah ke server (kemungkinan melebihi batas ukuran). Coba file yang lebih kecil.',
            'indeks.*.in' => 'Indeks tidak valid.',
        ], [
            'khs' => 'KHS',
        ]);

        $mataKuliah = MataKuliah::all()->keyBy('kode_mk');
        $bisaDiambil = $mataKuliah->filter(fn (MataKuliah $mk) => $mk->sudahBisaDiambil($semester))->keys()->all();
        $nilai = self::indeksTerisi($data, $bisaDiambil);

        $errors = [];
        if ($nilai->isNotEmpty() && ! $request->hasFile('khs') && ! $adaKhsLama) {
            $errors['khs'] = 'Unggah KHS ('.Dokumen::labelAturan().') sebagai bukti indeks mata kuliah yang kamu isi.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'ipk' => self::hitungIpk($nilai, $mataKuliah),
            'sks_diambil' => self::hitungSks($nilai, $mataKuliah),
            'nilai' => $nilai,
            'khs' => $request->file('khs'),
        ];
    }

    /**
     * IPK = Σ(indeks × SKS) ÷ Σ SKS dari mata kuliah yang diisi (A = 4 … E = 0).
     * Null kalau belum ada mata kuliah yang diisi, misalnya mahasiswa baru.
     */
    public static function hitungIpk(Collection $nilai, Collection $mataKuliah): ?float
    {
        $skala = self::skalaIndeks();
        $mutu = 0.0;
        $sks = 0;

        foreach ($nilai as $kode => $n) {
            $bobotSks = (int) ($mataKuliah[$kode]->sks ?? 0);
            $mutu += ($skala[$n['indeks']] ?? 0.0) * $bobotSks;
            $sks += $bobotSks;
        }

        return $sks > 0 ? round($mutu / $sks, 2) : null;
    }

    /** Jumlah SKS = Σ SKS mata kuliah yang diisi indeksnya. */
    public static function hitungSks(Collection $nilai, Collection $mataKuliah): int
    {
        return (int) $nilai->keys()->sum(fn (string $kode) => (int) ($mataKuliah[$kode]->sks ?? 0));
    }

    /** Indeks resmi Telkom University (A = 4 … E = 0), diturunkan dari konversi 0–1 di file bobot. */
    public static function skalaIndeks(): array
    {
        return array_map(fn ($v) => (float) $v * 4, config('bobot_potensi.konversi_indeks'));
    }

    public static function simpanDraft(Mahasiswa $mahasiswa, ?float $ipk, int $sks, Collection $nilai, ?array $khs): array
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
     * Catatan persiapan UAT lanjutan no. 8: semua MK yang sudah diambil disalin, bukan hanya MK
     * peminatan yang dipilih. Sesuai rumus A_k (PotenSI_Master_Data.md 4.3): setiap MK yang
     * dipetakan ke kompetensi k dan sudah diambil ikut dihitung, apa pun peminatannya.
     * Pengajuan lama tetap memakai salinan lamanya.
     */
    public static function salinKePengajuan(Mahasiswa $mahasiswa, PengajuanProfil $pengajuan, array &$fileBaru): void
    {
        $semuaNilai = $mahasiswa->nilaiRegistrasi()->get();
        $nilai = $semuaNilai;
        $khs = $mahasiswa->khsRegistrasi;

        if ($semuaNilai->isEmpty() || (! $khs && $semuaNilai->contains('sudah_diambil', true))) {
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

        $pengajuan->dokumen()->where('jenis_dokumen', JenisDokumen::Khs)->delete();

        if (! $khs) {
            return;
        }

        $tujuan = "pengajuan/{$pengajuan->id_pengajuan}/khs-".uniqid().'.'.($khs->tipe_file ?: 'pdf');
        Storage::disk('local')->copy($khs->path_file, $tujuan);
        $fileBaru[] = $tujuan;

        $pengajuan->dokumen()->create([
            'jenis_dokumen' => JenisDokumen::Khs,
            'nama_file' => $khs->nama_file,
            'path_file' => $tujuan,
            'ukuran_file' => $khs->ukuran_file,
            'tipe_file' => $khs->tipe_file,
            'tanggal_unggah' => $khs->tanggal_unggah ?? now(),
        ]);
    }

    /** Mata kuliah yang diisi indeksnya. Kolom nilai_angka tetap ada di tabel, tapi diisi null. */
    private static function indeksTerisi(array $data, array $bisaDiambil): Collection
    {
        $hasil = collect();

        foreach ($bisaDiambil as $kode) {
            $indeks = $data['indeks'][$kode] ?? null;

            if ($indeks !== null && $indeks !== '') {
                $hasil[$kode] = ['nilai_angka' => null, 'indeks' => $indeks];
            }
        }

        return $hasil;
    }
}
