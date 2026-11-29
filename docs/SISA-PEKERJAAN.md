# Status integrasi back end ke ERD (branch `Fadia`)

Diperbarui 29 Nov 2026. Semua item teknis dari daftar sebelumnya **sudah selesai**:

- [x] `_ringkasan-talenta` dan semua view sudah memakai field ERD; teks "menunggu rumus" sudah dihapus.
      Radar menampilkan target berupa bobot relatif job role.
- [x] Lint PHP bersih, 29 route terdaftar, `view:cache` dan `npm run build` sukses.
- [x] Smoke test di server sungguhan (`php artisan serve`, database `potensi`): login Prodi dan mahasiswa
      berhasil, dan semua halaman utama membalas 200.
- [x] Tes ditulis ulang untuk MySQL `potensi_test`: **41 tes lulus** (1 incomplete, lihat di bawah).
  - `tests/Unit/PerhitunganTest.php`: rumus dengan angka hitung manual (batas per kategori,
    min(…/10, 1), A_k, S_k, w = F/ΣF, V, kelayakan, peringkat seri, gap, skor peminatan).
  - `tests/Feature/MasterDataTest.php`: Σ(F/ΣF) = 1, |Σbobot − 1| ≤ 0,0006, kode valid,
    isi DB = `config/bobot_potensi.php`, tepat satu parameter aktif.
  - `tests/Feature/AuthRegistrasiTest.php`: login NIM/username, role, registrasi 2 langkah.
  - `tests/Feature/AlurPengajuanTest.php`: submit → `canSubmit` → tolak (wajib catatan) →
    resubmit (nomor tetap, IPK/nilai/skor berubah) → verifikasi → 51 skor + 15 hasil.
    Software Engineer dicek manual (V_hard 0,350 · V_soft 0,189 · V 0,286), halaman Prodi dan
    mahasiswa, unduh xlsx, akses dokumen, maks. 3 tag, dan validasi rubrik.
- [x] README diperbarui: perintah, payload snake_case,
      keputusan rumus, tabel draft, port MySQL.

Perbaikan yang ditemukan saat pengujian:
- `Number::fileSize` butuh ekstensi PHP `intl`, yang tidak ada di Herd/XAMPP. Sekarang ukuran file
  diformat manual.
- Bug lama: template kegiatan kosong di halaman resubmit mewarisi variabel `$buktiLama`
  sehingga terjadi error 500. Sudah diperbaiki.

## Masih terbuka (butuh tim / Kaprodi, bukan kode)

1. **Golden test Excel:** `tests/Feature/GoldenTest.php` masih incomplete. Isi dengan angka hitungan
   manual Excel untuk 1–2 mahasiswa dummy.
2. ~~`pemetaan_kompetensi` masih kosong.~~ **Selesai:** sudah diisi 119 baris untuk 20 MK
   (`master_data_potensi.sql` dan `update_pemetaan_kompetensi.sql` → `PemetaanKompetensiSeeder`).
   Nilai MK sekarang ikut S_k = (A_k + N_k)/2. Angka di `AlurPengajuanTest` dihitung ulang manual
   (Software Engineer: V_hard 0,350 · V_soft 0,189 · V 0,286).
3. **β = 0,6 dan ambang 0,5** masih default. Kalau diganti, tambah baris parameter baru lalu panggil
   `aktifkan()`.
4. **Uji manual di browser:** interaksi JS (pilihan tingkat mengikuti kategori, pratinjau skor, chip
   skill pendukung, radar) belum dicoba dengan klik sungguhan.
5. **Belum di-push.** Buat PR `Fadia → main` setelah tim meninjau.

## Catatan perilaku yang berubah (beri tahu tim)

- **Login:** username mahasiswa = NIM (`users.username`). Kolom password sekarang `password_hash`.
- **Pengajuan baru:** tidak bisa dibuat selama masih ada pengajuan yang ditolak; mahasiswa harus resubmit.
- **Tag skill:** form tetap memakai skill utama + pendukung (maks. 2), tapi ERD tidak membedakan
  keduanya. Saat resubmit, tag pertama ditampilkan sebagai skill utama.
- **Tampilan "diverifikasi oleh"** dihapus karena kolomnya tidak ada di ERD.
- **Seeder master data** menolak berjalan kalau sudah ada pengajuan. Pakai `migrate:fresh --seed`.
- **Tes** butuh MySQL menyala dan database `potensi_test`.
