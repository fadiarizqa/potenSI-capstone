# Audit enhancement: kode `Fadia` vs Master Data v1.3 dan ERD v4

> **Status 15 Des 2026: semua celah di bawah sudah ditangani** di branch `perbaikan-catatan-review`
> (migration `2026_12_15_000000_enhancement_master_data_v13`, `MasterDataV13Seeder`, rumus baru di
> `app/Support/Perhitungan.php`, checklist Prodi, `php artisan potensi:hitung-ulang`). Ringkasan ada di
> `CLAUDE.md` bagian 8 dan `docs/SISA-PEKERJAAN.md`. Tabel di bawah disimpan sebagai catatan audit awal.

15 Des 2026. Membandingkan kode di branch `Fadia` (commit `11f8ddc`) dengan
`docs/PotenSI_Master_Data.md` v1.3, `docs/PotenSI_Seed_Master_Data.json`,
`docs/bobot_potensi.py` (implementasi acuan), dan `docs/diagrams/PotenSI_ERD_ClassDiagram.md` v4.

## 1. Rumus (Bagian 4): kode masih rumus 29 Nov

| Hal | Kode sekarang (`app/Support/Perhitungan.php`) | v1.3 |
|---|---|---|
| Nilai MK | `nilai_angka/100`, fallback indeks | **Indeks saja** (A=4 … E=0) ÷ 4 |
| Skor akademik | S_MK = Σ b·n ÷ Σ b | **A_k = Σ indeks·SKS·f ÷ Σ SKS·f ÷ 4** (SKS ikut menimbang) |
| MK belum diambil | n = 0, tetap di pembagi | **Dikeluarkan** dari pembilang dan penyebut; A_k tidak tersedia bila tak ada MK terambil |
| Porsi akademik | 0,5 | **α = 0,6** |
| Skor kegiatan | skor penuh untuk tiap tag | **skor × f_tag** (utama 1,0 / pendukung 0,5); hanya kegiatan dan tag yang disetujui |
| Magang tidak relevan | tidak ada | skor **2** bila tak ada tag hard skill yang disetujui |
| Status kompetensi | terpenuhi ≥ 0,5 | **Kuat ≥ 0,75 · Terpenuhi ≥ 0,5 · Belum < 0,5** |
| Gap | semua kompetensi, urut gap | **Gap prioritas**: hanya status Belum, maks 3 HS + 3 SS |
| Skor peminatan | rata-rata V | **max V**, seri dipecah rata-rata V |
| Parameter | `beta`, `ambang_kelayakan` di DB; sisanya di config | α, β, ambang, ambang kuat/terpenuhi, T, f_tag di `parameter_perhitungan` |

## 2. Master data: perlu dimuat ulang

| Hal | DB sekarang | Seed v1.3 |
|---|---|---|
| Lowongan | 46 | 45 (12 pengganti, 7 dikode ulang) |
| `job_role_kompetensi` | 276 baris | **302 baris**, F berubah di semua peminatan |
| `pemetaan_kompetensi` | 119 baris, kolom `bobot` | **131 baris**, plus kolom `kategori` (utama/pendukung/soft) |
| Rubrik MAGANG | 5, 4 | 5, 4, **2 (tidak relevan)** |
| Nama EISD | "Enterprise Intelligent System Development" | "Enterprise Intelligent **and Systems** Development" |
| Nama job 2 | "IT Project Manager / Technical Program Manager" | "IT Project Manager" |
| Kunci MK | `kode_mk` resmi (BBK2AAB3) | kode singkat `MK-APSI`, `kode_kurikulum` dan `sks` **null** di seed |
| Kunci job role | `id_job_profile` 1–15 | kode teks `EISD-SE` |
| Lowongan | tidak disimpan | 45 lowongan + kode (opsional, untuk jejak asal F) |

## 3. Schema: tambahan yang dibutuhkan (ERD v4)

Semua tambahan bisa dibuat sebagai **migration baru** tanpa menghapus tabel:
- `parameter_perhitungan`: `alpha`, `ambang_kuat`, `ambang_terpenuhi`, `pembagi_t`, `f_tag_utama`, `f_tag_pendukung`, `gap_maks_per_jenis`
- `pemetaan_kompetensi`: `kategori`
- `mata_kuliah`: `kode_singkat` (MK-APSI)
- `job_profile`: `kode_job_profile` (EISD-SE)
- `kegiatan_kompetensi`: `peran` (UTAMA/PENDUKUNG), `disetujui`
- `kegiatan_non_akademik`: `status_verifikasi`, `relevan`
- `skor_kompetensi`: `skor_akademik` (nullable), `skor_kegiatan`, `status`
- `hasil_kecocokan`: `layak`
- tabel baru `gap_prioritas`, `skor_peminatan`, `lowongan_referensi`, `lowongan_kompetensi`

**Beda nama di ERD v4 dengan tabel yang sudah jalan:** `user` vs `users`, `tag_kegiatan` vs
`kegiatan_kompetensi`, dan `profil_talenta` atau `skor_kompetensi` yang ditulis "baru" padahal
sudah ada. Usul: **tabel yang ada tetap dipakai, kolomnya ditambah**. ERD v4 disesuaikan ke nama
tabel yang sudah jalan.

## 4. Alur dan tampilan yang terdampak

- **Verifikasi Prodi** sekarang hanya per pengajuan. v1.3 butuh persetujuan **per kegiatan dan per
  tag hard skill** (menentukan relevansi dan skor magang). Akibatnya, layar `prodi/approval/show`
  perlu kontrol tambahan.
- **Form kegiatan** sudah punya "skill utama + pendukung (maks. 2)", tetapi peran tag belum disimpan.
  Perlu disimpan ke `peran`. v1.3 juga mewajibkan **tepat 1 tag utama** per jenis yang diisi.
- **Dashboard**: status Kuat/Terpenuhi/Belum, gap prioritas 3 + 3, skor peminatan max.
- **Input nilai**: indeks wajib bila MK sudah diambil. `nilai_angka` tetap disimpan, tetapi tidak dipakai
  menghitung.

## 5. Tes

- `GoldenTest` (Mahasiswa A, IV.4.3) dan sebagian `PerhitunganTest` memakai angka rumus lama. Rumus
  diganti oleh desain, jadi angka harapannya **harus** diganti. Angka baru diambil dari
  `docs/bobot_potensi.py` (implementasi acuan yang terpisah dari PHP), bukan dari keluaran kode PHP.
- `MasterDataTest` (119 pemetaan, 276 baris) ikut berubah ke 131 / 302.
- `docs/test_bobot_potensi.py` membaca `PotenSI_Seed_Master_Data_v1.3.json`, sedangkan nama filenya
  `PotenSI_Seed_Master_Data.json`.

## 6. Rencana kerja (setelah disetujui, satu isu per commit)

1. Migration tambahan schema (bagian 3) + seeder update master data v1.3 (tanpa reset data).
2. `config/bobot_potensi.php` dan `Perhitungan.php` mengikuti `bobot_potensi.py`.
3. Simpan peran tag; verifikasi kegiatan dan tag di layar Prodi.
4. Simpan dan tampilkan status kompetensi, gap prioritas, dan skor peminatan.
5. Perbarui tes dan golden test, lalu tes paritas PHP vs Python dari seed yang sama.
6. Perbarui CLAUDE.md, README, dan SISA-PEKERJAAN.md.
