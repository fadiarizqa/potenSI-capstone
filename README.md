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
git checkout Mellafesa      # atau branch kamu sendiri

# 2. Pasang dependency
composer install
npm install

# 3. Siapkan file .env
cp .env.example .env
php artisan key:generate
```

### Database

1. Nyalakan MySQL (di XAMPP: **Manage Servers → MySQL Database → Start**).
2. Buat database bernama `potensi_capstone` (lewat phpMyAdmin di http://localhost/phpmyadmin, atau perintah di bawah).
3. Cek bagian database di `.env` (default-nya sudah cocok untuk XAMPP: user `root` tanpa password):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=potensi_capstone
DB_USERNAME=root
DB_PASSWORD=
```

Membuat database lewat terminal (XAMPP di Mac):

```bash
/Applications/XAMPP/xamppfiles/bin/mysql -u root -e "CREATE DATABASE potensi_capstone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

4. Buat tabel + isi data awal (peminatan, mata kuliah, skill, job profile, akun contoh):

```bash
php artisan migrate --seed
```

### Batas upload PHP (wajib)

Upload KHS & bukti kegiatan maksimal **5 MB**, tapi bawaan PHP hanya **2 MB** (file lebih besar akan "hilang" dan form bilang belum diunggah). Naikkan batasnya:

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
| `php artisan test` | Menjalankan semua test |
| `php artisan migrate` | Menerapkan migrasi baru (data tetap) |
| `php artisan migrate:fresh --seed` | Reset database + isi ulang data awal (**semua data terhapus**) |
| `php artisan db:seed --class=MasterDataSeeder` | Perbarui data peminatan & mata kuliah |
| `php artisan db:seed --class=ProfilKarierSeeder` | Perbarui daftar skill & job profile |
| `vendor/bin/pint` | Merapikan format kode PHP |
| `npm run build` | Build CSS/JS kalau tidak memakai `composer run dev` |

## 4. Akun untuk mencoba

Dibuat oleh seeder (`database/seeders/DatabaseSeeder.php`):

| Role | Login (NIM/Username) | Password |
|---|---|---|
| Admin Prodi | `admin.prodi` | `password123` |
| Mahasiswa | `1202220000` | `password123` |

Akun mahasiswa contoh dibuat tanpa registrasi lengkap, jadi data akademiknya kosong. Untuk mencoba alur lengkap, **daftar akun baru** lewat halaman registrasi.

## 5. Fitur

### Mahasiswa
- **Registrasi 2 langkah**: data akun → nilai mata kuliah wajib per peminatan + unggah KHS. Mata kuliah yang belum waktunya (berdasarkan angkatan) otomatis "Belum diambil". Pilihan kelas mengikuti angkatan (2022 → SI-46-xx, dst).
- **Profil Karier (3 langkah)**: pilih peminatan & job profile → cek data akademik → isi kegiatan non-akademik (magang, sertifikasi, lomba, pelatihan, seminar) lengkap dengan skill utama/pendukung dan bukti PDF. Submit menghasilkan **Pengajuan**.
- **Status Verifikasi**: daftar pengajuan + detail (termasuk modal detail tiap kegiatan) dan catatan Prodi kalau ditolak.
- **Resubmit**: pengajuan yang ditolak bisa diperbaiki dan diajukan ulang (pengajuan yang sama diperbarui, statusnya kembali "Menunggu").
- **Dashboard**: job profile & peminatan aktif, status data, radar hard skill & soft skill dari kegiatan terverifikasi.

### Admin Prodi
- **Dashboard**: mahasiswa aktif, status pengisian data, sebaran peminatan, peminatan per kelas, kecenderungan job role yang dituju.
- **Approval**: daftar pengajuan (tab status, cari, filter, urutkan) → detail → **Verifikasi** atau **Tolak** (wajib catatan). Keputusan tidak bisa diubah lagi dan tercatat siapa yang memutuskan.
- **Data Mahasiswa**: daftar seluruh mahasiswa + filter, detail per mahasiswa (ringkasan profil talenta, data akademik, data non-akademik), dan **unduh .xlsx**.

## 6. Struktur penting

```
app/
├── Enums/
│   ├── KategoriKegiatan.php      # Tabel bobot kegiatan (skor maks & batas per kompetensi)
│   ├── Role.php                  # mahasiswa | prodi
│   └── StatusPengajuan.php       # menunggu | terverifikasi | ditolak
├── Http/Controllers/
│   ├── Auth/                     # Login & registrasi
│   ├── Concerns/ValidasiKegiatan.php  # Aturan validasi kegiatan (submit & resubmit)
│   ├── Mahasiswa/                # Dashboard, Profil Karier, Status Verifikasi, Resubmit
│   └── Prodi/                    # Dashboard, Approval, Data Mahasiswa
└── Support/
    ├── DashboardMahasiswa.php    # Data dashboard mahasiswa + tempat rumus kecocokan
    ├── SkorKegiatan.php          # RUMUS SKOR kegiatan
    └── Semester.php              # Semester berjalan dari angkatan

config/potensi.php                # Rentang angkatan, kelas, indeks nilai, warna peminatan
database/seeders/                 # Data master (peminatan, mata kuliah, skill, job profile)
resources/views/                  # Tampilan Blade (components/, mahasiswa/, prodi/, ...)
resources/css/app.css             # Warna & gaya dasar (field, tombol, kartu)
resources/js/app.js               # Interaksi (tab, dropdown, kegiatan, modal, dll.)
public/images/icons/              # Ikon dari Figma (vuesax)
```

File yang diunggah (KHS & bukti kegiatan) disimpan di `storage/app/private/` dan **tidak ikut ke Git**.

## 7. Yang masih perlu dikerjakan

### Rumus skor & kecocokan
Bagian yang menampilkan **"menunggu rumus"** (persentase kecocokan, kompetensi terpenuhi, peringkat job role, gap kompetensi, kolom "Job role teratas" di Data Mahasiswa, kartu "Layak ≥ 1 job role" di Dashboard Prodi) akan terisi otomatis setelah rumusnya dibuat:

| File | Yang perlu diisi |
|---|---|
| `app/Support/SkorKegiatan.php` → `skorPerKegiatan()` | Skor per tingkat (mis. magang ≥ 3 bulan & relevan = 5). Saat ini setiap kegiatan diberi skor maksimal kategorinya. |
| `app/Support/SkorKegiatan.php` → `skorPerSkill()` | Apakah skill pendukung ikut dihitung, dan peran nilai mata kuliah. |
| `resources/js/app.js` → bagian "Tabel bobot skor" | Hitungan live di form — **samakan** dengan `skorPerKegiatan()`. |
| `app/Support/DashboardMahasiswa.php` → `kecocokan()` | Rumus kecocokan dengan target skill tiap job profile. Bentuk data yang diharapkan tampilan sudah ditulis di komentarnya. |
| `app/Http/Controllers/Prodi/DashboardController.php` | Kartu "Layak ≥ 1 job role" dan tab "Paling cocok". |

Tabel bobot ada di `app/Enums/KategoriKegiatan.php`. Kolom `tingkat` di tabel `kegiatan` sudah disiapkan untuk menyimpan tingkat/capaian kegiatan.

### Data yang perlu dicek
- SKS & semester mata kuliah di `database/seeders/MasterDataSeeder.php` masih perkiraan.
- Batas indeks nilai & daftar kelas di `config/potensi.php`.

## 8. Alur kerja Git

Setiap anggota bekerja di branch masing-masing, lalu digabung ke `main` lewat Pull Request.

```bash
git checkout Mellafesa            # pindah ke branch kerja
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
| `Unknown database 'potensi_capstone'` | Database belum dibuat (lihat bagian [Database](#database)). |
| `No application encryption key has been specified` | Jalankan `php artisan key:generate`. |
| Upload KHS/bukti selalu dibilang belum diunggah | Batas upload PHP masih 2 MB — lihat [Batas upload PHP](#batas-upload-php-wajib), lalu jalankan ulang server. |
| Tampilan berantakan tanpa gaya | Pastikan `composer run dev` berjalan, atau jalankan `npm run build`. |
| `Port 8000 already in use` | Ada server lain yang masih jalan; tutup terminal lamanya atau `php artisan serve --port=8001`. |
| Akun contoh tidak bisa login | Jalankan `php artisan db:seed`. Username Prodi pakai titik: `admin.prodi`. Setelah 5x salah, login dikunci ±1 menit. |
| Halaman error setelah `git pull` | Jalankan `composer install`, `npm install`, dan `php artisan migrate`. |
