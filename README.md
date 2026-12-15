# PotenSI

Sistem talent management untuk mahasiswa S1 Sistem Informasi. Mahasiswa mengisi profil karier (nilai akademik + kegiatan non-akademik), Prodi memverifikasi datanya, lalu sistem menampilkan profil talenta (radar skill, kecocokan job role, gap kompetensi).

Dibangun dengan **Laravel 13**, **Blade + Tailwind CSS 4**, dan **MySQL**.

---

## Daftar isi

1. [Kebutuhan](#1-kebutuhan)
2. [Setup pertama kali](#2-setup-pertama-kali)
3. [Menjalankan project](#3-menjalankan-project)
4. [Akun untuk mencoba](#4-akun-untuk-mencoba)
5. [Fitur](#5-fitur)
6. [Struktur penting](#6-struktur-penting)
7. [Yang masih perlu dikerjakan](#7-yang-masih-perlu-dikerjakan)
8. [Alur kerja Git](#8-alur-kerja-git)
9. [Masalah yang sering muncul](#9-masalah-yang-sering-muncul)

---

## 1. Kebutuhan

| Software | Versi | Keterangan |
|---|---|---|
| PHP | 8.3 ke atas | Paling gampang lewat [php.new](https://php.new) / Laravel Herd |
| Composer | 2.x | Biasanya ikut terpasang bersama PHP dari php.new |
| Node.js + npm | 20 ke atas | Untuk Vite / Tailwind |
| MySQL / MariaDB | 8 / 10.x | Bisa pakai **XAMPP** (cukup nyalakan MySQL-nya saja) |

Cek versinya:

```bash
php -v
composer -V
node -v
```

## 2. Setup pertama kali

```bash
# 1. Clone repo dan masuk ke branch kerja
git clone https://github.com/fadiarizqa/potenSI-capstone.git
cd potenSI-capstone
git checkout Fadia          # atau branch kamu sendiri

# 2. Pasang dependency
composer install
npm install

# 3. Siapkan file .env
cp .env.example .env
php artisan key:generate
```

### Database

1. Nyalakan MySQL (di XAMPP: **Manage Servers → MySQL Database → Start**).
2. Buat database **`potensi`** (aplikasi) dan **`potensi_test`** (khusus `php artisan test`), lewat phpMyAdmin di http://localhost/phpmyadmin atau perintah di bawah.
3. Cek bagian database di `.env` (default-nya cocok untuk XAMPP: user `root` tanpa password). **Cek port MySQL XAMPP-mu** (XAMPP Control Panel / `my.ini`); kalau bukan 3306 (mis. 3308), ubah `DB_PORT`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=potensi
DB_USERNAME=root
DB_PASSWORD=
```

Membuat database lewat terminal:

```bash
# Windows (sesuaikan -P dengan port MySQL XAMPP)
C:\xampp\mysql\bin\mysql -u root -P 3306 -e "CREATE DATABASE potensi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE potensi_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Mac
/Applications/XAMPP/xamppfiles/bin/mysql -u root -e "CREATE DATABASE potensi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE potensi_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

4. Buat tabel + isi master data (dasar `database/master_data_potensi.sql`, lalu Master Data v1.3 dari `database/master_data_v1.3.json`) + akun contoh:

```bash
php artisan migrate:fresh --seed
```

### Batas upload PHP (wajib)

Upload KHS & bukti kegiatan maksimal **5 MB** per file (PDF/JPG/JPEG/PNG), tapi bawaan PHP hanya **2 MB** (file lebih besar akan "hilang" dan form bilang belum diunggah). Naikkan batasnya:

```bash
php --ini        # lihat lokasi "Loaded Configuration File"
```

Buka file `php.ini` itu, lalu tambahkan/ubah:

```ini
upload_max_filesize = 12M
post_max_size = 110M
```

Setelah diubah, **matikan dan jalankan ulang** server (`composer run dev`).

## 3. Menjalankan project

```bash
composer run dev
```

Perintah ini menyalakan server Laravel, Vite, queue, dan log sekaligus. Buka **http://localhost:8000**.

Setiap kali mulai kerja: nyalakan MySQL dulu → `composer run dev`. Tekan `Ctrl + C` untuk berhenti.

Perintah lain yang berguna:

| Perintah | Fungsi |
|---|---|
| `php artisan test` | Menjalankan semua test (memakai database `potensi_test`) |
| `php artisan migrate` | Menerapkan migrasi baru (data tetap) |
| `php artisan migrate:fresh --seed` | Reset database + isi ulang data awal (**semua data terhapus**) |
| `php artisan db:seed --class=MasterDataSeeder` | Isi ulang master data dasar (hanya kalau belum ada pengajuan; selain itu pakai `migrate:fresh --seed`) |
| `php artisan db:seed --class=MasterDataV13Seeder` | Perbarui master data ke v1.3 (aman untuk database yang sudah berisi pengajuan; aman diulang) |
| `php artisan potensi:hitung-ulang` | Hitung ulang semua profil talenta terverifikasi dengan parameter aktif |
| `vendor/bin/pint` | Merapikan format kode PHP |
| `npm run build` | Build CSS/JS kalau tidak memakai `composer run dev` |

## 4. Akun untuk mencoba

Dibuat oleh seeder (`database/seeders/DatabaseSeeder.php`):

| Role | Login (NIM/Username) | Password |
|---|---|---|
| Admin Prodi | `admin.prodi` | `password123` |
| Mahasiswa | `1202220000` | `password123` |

Mahasiswa login memakai **NIM** (disimpan sebagai `users.username`). Akun mahasiswa contoh dibuat tanpa nilai MK & KHS, jadi belum bisa mengajukan. Untuk mencoba alur lengkap, **daftar akun baru** lewat halaman registrasi.

## 5. Fitur

### Mahasiswa
- **Registrasi 2 langkah**: data akun → nilai mata kuliah wajib per peminatan + unggah KHS. Mata kuliah yang belum waktunya (berdasarkan angkatan) otomatis "Belum diambil". Pilihan kelas mengikuti angkatan (2022 → SI-46-xx, dst).
- **Profil Karier (3 langkah)**: pilih peminatan & job profile → cek data akademik → isi kegiatan non-akademik (magang, sertifikasi, lomba, pelatihan, seminar) lengkap dengan skill utama/pendukung dan bukti (PDF/JPG/PNG). Submit menghasilkan **Pengajuan**.
- **Status Verifikasi**: daftar pengajuan + detail (termasuk modal detail tiap kegiatan) dan catatan Prodi kalau ditolak.
- **Resubmit**: pengajuan yang ditolak bisa diperbaiki dan diajukan ulang (pengajuan yang sama diperbarui, statusnya kembali "Menunggu").
- **Dashboard**: job profile & peminatan aktif, status data, radar hard skill & soft skill dari kegiatan terverifikasi.

### Admin Prodi
- **Dashboard**: mahasiswa aktif, status pengisian data, sebaran peminatan, peminatan per kelas, kecenderungan job role yang dituju.
- **Approval**: daftar pengajuan (tab status, cari, filter, urutkan) → detail → **Verifikasi** atau **Tolak** (wajib catatan). Keputusan tidak bisa diubah lagi dan tercatat siapa yang memutuskan.
- **Data Mahasiswa**: daftar seluruh mahasiswa + filter, detail per mahasiswa (ringkasan profil talenta, data akademik, data non-akademik), dan **unduh .xlsx**.

## 6. Struktur penting

```
docs/PotenSI_Master_Data.md        # Master Data v1.3: kompetensi, bobot, rumus, parameter (acuan utama)
docs/PotenSI_Seed_Master_Data.json # Seed v1.3 (salinan: database/master_data_v1.3.json → MasterDataV13Seeder)
docs/bobot_potensi.py              # Implementasi acuan rumus (Python); GoldenTest mengikuti angka dari sini
docs/diagrams/                     # ERD v4 dan class diagram (PotenSI_ERD.mmd, PotenSI_ClassDiagram.mmd)
database/schema_potensi.sql        # Schema dasar 29 Nov 2026; tambahan v1.3 ada di migration 2026_12_15_*
database/master_data_potensi.sql   # Master data dasar (dipakai MasterDataSeeder)
app/
├── Enums/                         # Role, StatusPengajuan, JenisDokumen, JenisKompetensi (nilai = ERD)
├── Models/                        # Sesuai class diagram (Mahasiswa, PengajuanProfil, ProfilTalenta, ...)
├── Support/Perhitungan.php        # RUMUS v1.3: A_k, N_k, S_k + status, V, layak, gap prioritas, skor peminatan
├── Support/DataAkademik.php       # Nilai MK + KHS: registrasi -> disalin ke tiap pengajuan
├── Support/DashboardMahasiswa.php # Ringkasan profil talenta (hanya membaca hasil hitung)
└── Http/Controllers/              # Auth, Mahasiswa, Prodi
config/potensi.php                 # Angkatan, kelas, indeks nilai, batas dokumen (KB), warna peminatan
tests/Unit/PerhitunganTest.php     # Rumus dengan angka hitung manual
tests/Feature/                     # Master data, login/registrasi, alur pengajuan lengkap
```

Profil talenta dihitung otomatis saat Prodi menekan **Verifikasi** (`ProfilTalenta::calculate()`),
memakai parameter yang aktif (`parameter_perhitungan.is_active = 1`).

File yang diunggah (KHS & bukti kegiatan) disimpan di `storage/app/private/` dan **tidak ikut ke Git**.

## 7. Yang masih perlu dikerjakan

- **Pengujian otomatis** sudah mencakup 30 test case dokumen pengujian sistem: `tests/Feature/PengujianSistemTest.php` (black-box, nama tes = ID test case) dan `tests/Feature/GoldenTest.php` (HIT-01 Mahasiswa A). Jalankan `php artisan test --filter=PengujianSistemTest` untuk skenario black-box saja.
- **Master Data v1.3 (15 Des 2026)** sudah diterapkan: 302 bobot job role, 131 pemetaan MK, 45 lowongan acuan, rumus α = 0,6 dengan SKS dan f_tag. Database lama naik ke v1.3 dengan:
  ```bash
  php artisan migrate
  php artisan db:seed --class=MasterDataV13Seeder
  php artisan potensi:hitung-ulang
  ```
  Profil lama dihitung ulang dengan parameter v1.3; baris parameter lama tetap disimpan untuk jejak.
- Lihat juga `docs/SISA-PEKERJAAN.md` ("Masih terbuka").

## 8. Alur kerja Git

Setiap anggota bekerja di branch masing-masing, lalu digabung ke `main` lewat Pull Request.

```bash
git checkout Fadia                # pindah ke branch kerja
git pull                          # ambil perubahan terbaru

# ... ubah kode ...

php artisan test                  # pastikan test tetap lulus
git add .
git commit -m "jelaskan perubahannya"
git push
```

Lalu buka GitHub → **Compare & pull request** → `base: main ← compare: <branch kamu>`.

Jangan commit file `.env` (berisi password database & APP_KEY) — sudah otomatis diabaikan oleh `.gitignore`.

## 9. Masalah yang sering muncul

| Masalah | Solusi |
|---|---|
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL belum dinyalakan (XAMPP → Start MySQL). |
| `SQLSTATE[HY000] [2002]` padahal MySQL sudah menyala | Port salah: samakan `DB_PORT` di `.env` dengan port MySQL XAMPP (cek `my.ini`, mis. 3308). |
| `The "intl" PHP extension is required` | Tidak dipakai lagi oleh aplikasi; kalau muncul dari paket lain, aktifkan `extension=intl` di php.ini. |
| `Unknown database 'potensi'` | Database belum dibuat (lihat bagian [Database](#database)). |
| `No application encryption key has been specified` | Jalankan `php artisan key:generate`. |
| Upload KHS/bukti selalu dibilang belum diunggah | Batas upload PHP masih 2 MB — lihat [Batas upload PHP](#batas-upload-php-wajib), lalu jalankan ulang server. |
| Tampilan berantakan tanpa gaya | Pastikan `composer run dev` berjalan, atau jalankan `npm run build`. |
| `Port 8000 already in use` | Ada server lain yang masih jalan; tutup terminal lamanya atau `php artisan serve --port=8001`. |
| Akun contoh tidak bisa login | Jalankan `php artisan db:seed`. Username Prodi pakai titik: `admin.prodi`. Setelah 5x salah, login dikunci ±1 menit. |
| Halaman error setelah `git pull` | Jalankan `composer install`, `npm install`, dan `php artisan migrate`. |
