# Status integrasi back end ke ERD (branch `Fadia`)

## Pembaruan 15 Des 2026 — Master Data v1.3 / ERD v4 (branch `perbaikan-catatan-review`)

- [x] Rumus v1.3 diterapkan dan sama dengan `docs/bobot_potensi.py`: A_k dari indeks × SKS × f_m,
      N_k dengan f_tag (utama 1,0, pendukung 0,5), S_k = 0,6·A_k + 0,4·N_k, status Kuat/Terpenuhi/Belum,
      layak disimpan, gap prioritas maks. 3 hard + 3 soft, skor peminatan = V tertinggi.
- [x] Master data v1.3: nama EISD & ITPM, kode singkat (`MK-APSI`, `EISD-SE`) di kolom tambahan,
      302 baris F/w, 131 pemetaan MK, rubrik Magang 2 = tidak relevan, 45 lowongan acuan.
- [x] Prodi menyetujui per kegiatan dan per tag lewat checklist di halaman approval (default semua
      dicentang). Kegiatan/tag yang tidak dicentang tidak dihitung; magang tanpa hard skill disetujui → skor 2.
- [x] `php artisan potensi:hitung-ulang`: profil lama dihitung ulang dengan parameter v1.3 (baris #2);
      baris parameter lama (#1) tetap ada. Sudah dicoba pada salinan database dev (4 profil).
- [x] Tes: **90 tes lulus, 1.760 assertion** (`GoldenTest` kini memakai angka dari `bobot_potensi.py`,
      toleransi 0,0001); `docs/test_bobot_potensi.py` 23 lulus.
- Database yang sudah berisi data: `php artisan migrate` → `php artisan db:seed --class=MasterDataV13Seeder`
  → `php artisan potensi:hitung-ulang`.
- Angka di bawah (29 Nov 2026, rumus lama: 119 pemetaan, S_k = 0,5·S_MK + 0,5·N_k) sudah tidak berlaku.

Diperbarui 29 Nov 2026. Semua item teknis dari daftar sebelumnya **sudah selesai**:

- [x] `_ringkasan-talenta` dan semua view sudah memakai field ERD; teks "menunggu rumus" sudah dihapus.
      Radar menampilkan target berupa bobot relatif job role.
- [x] Lint PHP bersih, 29 route terdaftar, `view:cache` dan `npm run build` sukses.
- [x] Smoke test di server sungguhan (`php artisan serve`, database `potensi`): login Prodi dan mahasiswa
      berhasil, dan semua halaman utama membalas 200.
- [x] Tes untuk MySQL `potensi_test`: **79 tes lulus, 1.124 assertion** (tidak ada yang incomplete).
  - `tests/Feature/PengujianSistemTest.php`: 28 test case black-box dokumen "IV.4 Pengujian
    Fungsionalitas Sistem", satu metode per ID (AUTH-01 … SEC-01), termasuk yang dulu manual
    (AUTH-04, REG-02, KEG-03, APR-01, APR-02, DSH-03, DSH-04).
  - `tests/Feature/GoldenTest.php`: HIT-01 Mahasiswa A (21 S_k, 15 kecocokan, 5 skor peminatan,
    3 gap) + uji sensitivitas sertifikat AWS, angka dari hitungan manual IV.4.3, toleransi ±0,001.
  - `tests/Unit/PerhitunganTest.php`: rumus dengan angka hitung manual (batas per kategori,
    min(…/10, 1), S_MK + konversi indeks + MK belum diambil = 0, S_k dengan porsi akademik,
    contoh wajib PBO 85/WAD 82, w = F/ΣF, V, ambang terpenuhi vs kelayakan, peringkat seri,
    gap, skor peminatan).
  - `tests/Feature/MasterDataTest.php`: Σ(F/ΣF) = 1, |Σbobot − 1| ≤ 0,0006, kode valid,
    pemetaan 119 baris, isi DB = `config/bobot_potensi.php`, tepat satu parameter aktif.
  - `tests/Feature/AuthRegistrasiTest.php`: login NIM/username, role, registrasi 2 langkah.
  - `tests/Feature/AlurPengajuanTest.php`: submit (hanya MK peminatan) → `canSubmit` → tolak →
    resubmit (nomor tetap, ganti peminatan menyalin MK baru) → verifikasi → 51 skor + 15 hasil.
    Software Engineer dicek manual (V_hard 0,213 · V_soft 0,106 · V 0,170), halaman Prodi dan
    mahasiswa, unduh xlsx, akses dokumen, maks. 3 tag, rubrik, file > 5.120 KB ditolak.
- [x] README diperbarui: perintah, payload snake_case,
      keputusan rumus, tabel draft, port MySQL.

Perbaikan yang ditemukan saat pengujian:
- `Number::fileSize` butuh ekstensi PHP `intl`, yang tidak ada di Herd/XAMPP. Sekarang ukuran file
  diformat manual.
- Bug lama: template kegiatan kosong di halaman resubmit mewarisi variabel `$buktiLama`
  sehingga terjadi error 500. Sudah diperbaiki.

## Masih terbuka (butuh tim / Kaprodi, bukan kode)

1. ~~Golden test Excel masih incomplete.~~ **Selesai:** diisi Mahasiswa A dari dokumen pengujian IV.4.3.
   Dua angka dokumen berbeda 0,001 dari sistem karena pembulatan (masih dalam toleransi):
   V_soft Cloud Computing Engineer (tepatnya 0,3375; dokumen 0,337, sistem 0,338) dan skor peminatan
   SAG (dokumen 0,239; sistem 0,238 = rata-rata V yang sudah dibulatkan 3 desimal).
2. ~~`pemetaan_kompetensi` masih kosong.~~ **Selesai:** sudah diisi 119 baris untuk 20 MK
   (`master_data_potensi.sql` dan `update_pemetaan_kompetensi.sql` → `PemetaanKompetensiSeeder`).
   Nilai MK ikut S_k = 0,5·S_MK + 0,5·N_k (rumus terbaru, lihat `docs/bobot_potensi.py`).
3. **β = 0,6 dan ambang 0,5** masih default. Kalau diganti, tambah baris parameter baru lalu panggil
   `aktifkan()`.
4. **Uji manual di browser:** interaksi JS (pilihan tingkat mengikuti kategori, pratinjau skor, chip
   skill pendukung, radar) belum dicoba dengan klik sungguhan.
5. **Belum di-push.** Buat PR `Fadia → main` setelah tim meninjau.

## Catatan perilaku yang berubah (beri tahu tim)

- **Login:** username mahasiswa = NIM (`users.username`). Kolom password sekarang `password_hash`.
- **Pengajuan baru:** tidak bisa dibuat selama masih ada pengajuan yang ditolak; mahasiswa harus resubmit.
- **Tag skill:** form memakai skill utama + pendukung (maks. 2). Sejak v1.3 perannya disimpan di
  `kegiatan_kompetensi.peran` (UTAMA/PENDUKUNG). Untuk data lama, tag pertama per jenis (urut abjad)
  dijadikan utama oleh migration.
- **Tampilan "diverifikasi oleh"** dihapus karena kolomnya tidak ada di ERD.
- **Seeder master data dasar** menolak berjalan kalau sudah ada pengajuan. `MasterDataV13Seeder` aman
  dijalankan kapan saja (hanya tabel master).
- **Nilai MK di pengajuan:** hanya MK peminatan yang dipilih (EISD 4 MK, SAG 5 MK, dst.). MK
  peminatan yang belum diambil dihitung 0. Draft akademik tetap menyimpan ke-20 MK.
- **Upload:** KHS dan bukti kegiatan boleh PDF/JPG/JPEG/PNG, maksimal 5 MB per file (sebelumnya hanya PDF).
- **Tes** butuh MySQL menyala dan database `potensi_test`.
- **Sumber data dashboard** (mahasiswa & tab Ringkasan Prodi), diubah 15 Des 2026 sesuai catatan review:
  - semua kartu (hero, kompetensi terpenuhi, kesesuaian pilihan, top 5 kecocokan job role, gap) → pengajuan
    yang **terakhir diverifikasi** (`tanggal_verifikasi` terbaru). Tidak ada lagi akumulasi antarpengajuan;
    label "Rekomendasi" = job di top 5 yang bukan pilihan di pengajuan itu;
  - radar hard skill dan soft skill → default skor pengajuan terakhir; masing-masing punya dropdown
    pengajuan (`radar_hard_pengajuan`, `radar_soft_pengajuan`) dan dropdown job pembanding.
- **Riwayat:** hasil setiap pengajuan tetap bisa dilihat. Mahasiswa: Status Verifikasi (job dipilih + job
  teratas), detail pengajuan menampilkan 15 job role (top 5 + "Lihat semua"). Prodi: tab "Riwayat pengajuan"
  di detail data mahasiswa, tautan ke detail Approval.
- **Data akademik (15 Des 2026):** IPK tidak diketik, dihitung Σ(indeks × SKS) ÷ Σ SKS dari MK yang diisi
  (A = 4 … E = 0); null kalau belum ada MK. Jumlah SKS minimal = total SKS MK yang diisi. KHS wajib hanya
  kalau ada MK yang diisi nilainya, sehingga mahasiswa baru bisa mendaftar dan mengajukan tanpa KHS.
- **Non-akademik tidak wajib:** form mulai tanpa kegiatan; submit tanpa kegiatan diterima.
- **Setelah submit pengajuan:** tetap di halaman Profil Karier dengan popup ("Tutup" / "Lihat status").
- **Kolom wajib** ditandai `*` (komponen `<x-wajib />`).
- **Verifikasi Prodi:** setelah verifikasi tetap di halaman detail (popup "Tutup"), hasil kecocokan langsung tampil.
