# Sisa pekerjaan — integrasi back end ke ERD (branch `Fadia`, status WIP)

Terakhir dikerjakan: 29 Nov 2026. Commit WIP ini **belum dites** dan aplikasi **belum bisa dijalankan
penuh**. Beberapa view dan semua tes masih memakai struktur lama.

## Sudah selesai

- **Database:** migration `2026_11_29_100000_create_potensi_schema.php` dan `users` dibuat sesuai
  `database/schema_potensi.sql`. Sudah dicek ke MariaDB XAMPP lewat `information_schema`: kolom,
  constraint, dan aturan FK **identik** dengan schema acuan.
- **Tabel draft di luar ERD:** `nilai_registrasi` dan `dokumen_registrasi`, untuk menyimpan nilai MK
  dan KHS saat registrasi (keputusan 29 Nov 2026).
- **Seeder:** `MasterDataSeeder` menjalankan `database/master_data_potensi.sql` (5 peminatan, 15 job,
  20 MK, 51 kompetensi, 276 F, 11 rubrik, 1 parameter aktif). Akun contoh: `admin.prodi` dan `1202220000`,
  password `password123`.
- **Bobot:** `config/bobot_potensi.php` dibuat otomatis dari `docs/bobot_potensi.py`.
- **Model:** semua class di class diagram (User, Mahasiswa, PengajuanProfil, KegiatanNonAkademik,
  Dokumen, ProfilTalenta, HasilKecocokan, dan lain-lain), lengkap dengan method
  canSubmit/approve/reject/resubmit/calculate.
- **Rumus:** `app/Support/Perhitungan.php` (fungsi murni), yaitu N_k, A_k, S_k, w = F/ΣF, V_hard, V_soft,
  V, gap, kelayakan, peringkat, dan skor per peminatan. Dipanggil `ProfilTalenta::calculate()` saat Prodi
  memverifikasi pengajuan.
- **Controller:** semua sudah ditulis ulang untuk ERD, termasuk registrasi, Profil Karier, resubmit
  (IPK, SKS, nilai, dan KHS bisa diubah), status verifikasi, approval, dashboard Prodi
  (kartu "Layak ≥ 1 job role" dan tab "Paling cocok"), serta data mahasiswa (job role teratas dan
  kecocokan).
- **View yang sudah disesuaikan:** registrasi langkah 2 (partial `_form-akademik`), Profil Karier
  langkah 1–3 (pilihan tingkat/rubrik skor), status verifikasi, resubmit, detail pengajuan dan modal
  kegiatan, approval, dashboard Prodi, serta Data Mahasiswa index/show (dengan pop-up "ada pengajuan
  yang perlu diverifikasi").
- **JS:** pratinjau skor menjumlahkan rubrik, dan pilihan tingkat mengikuti kategori. Tidak ada angka
  bobot di JS.

## Sisa pekerjaan (urutan yang disarankan)

1. **`resources/views/mahasiswa/_ringkasan-talenta.blade.php`** belum disesuaikan:
   - ganti `jobProfile->nama` dengan `nama_job_profile`, dan `peminatan->kode` dengan `kode_peminatan`
   - hapus teks "menunggu rumus"
   - pakai `$skill['target']` di `<x-chart.radar :target=…>`, dengan legenda "Kebutuhan job role (bobot relatif)"
   - ganti "pada job role teratas" menjadi "pada job profile tujuan"
   - pakai `$kecocokan['teratas']` dan `peringkatDituju`
2. **Cek sisa view:** `components/layouts/app.blade.php` (memakai `$user->name` dan `identifier()`;
   harusnya jalan lewat accessor), `auth/register.blade.php` (nama field tidak berubah), dan
   `mahasiswa/dashboard.blade.php` (`$pengajuanTerakhir->nomor` harus diganti `nomor_pengajuan`).
   Cari sisa field lama di view:
   `grep -rnE "->(nomor|nama|kode|id|user|created_at|diverifikasi_at|bukti_[a-z]+|kategori->label)\b" resources/views`.
3. **Lint dan smoke test:** `php -l` untuk semua file PHP, lalu `php artisan route:list`,
   `php artisan view:cache`, dan `npm run build`. Setelah itu coba alur lengkap di browser:
   registrasi → Profil Karier → submit → Prodi tolak → resubmit → Prodi verifikasi → dashboard.
4. **Tes:** semua tes di `tests/Feature/*` masih memakai struktur lama dan harus ditulis ulang.
   - Ubah `phpunit.xml` ke MySQL `potensi_test` (CHECK, ENUM, dan file master data butuh MySQL),
     lalu jalankan `MasterDataSeeder` di `setUp`.
   - Tes wajib (CLAUDE.md bagian 7):
     - Σ(F/ΣF) = 1 per job per jenis, dan |Σbobot − 1| ≤ 0,0006
     - semua kode di `job_role_kompetensi` ada di `kompetensi`
     - isi database sama dengan `config/bobot_potensi.php`
     - golden test 1–2 mahasiswa dummy. **Angka pembandingnya dihitung manual di Excel oleh tim**;
       jangan menyalin hasil kode.
     - skor kegiatan di atas batas: `min(…, batas)` dan `min(…/10, 1)`
     - `canSubmit`, resubmit hanya saat DITOLAK, dan nomor pengajuan tetap
     - maks. 3 tag HS dan 3 tag SS per kegiatan
5. **Dokumentasi:**
   - Ganti `CLAUDE.md` repo (isinya sekarang bootstrap Laravel Boost) dengan `CLAUDE.md` dari folder
     Preparation. Isi bagian "Perintah" dan pilihan payload (snake_case, mengikuti ERD).
   - Catat keputusan di bagian 8:
     - S_k = (A_k + N_k)/2 jika ada pemetaan MK yang sudah diambil, selain itu N_k
     - kompetensi terpenuhi jika S_k ≥ ambang
     - skor peminatan = rata-rata V
     - tabel draft akademik
     - `ukuran_file` disimpan dalam KB, maksimal 5120
     - utama/pendukung tidak disimpan
     - kolom "diverifikasi oleh" dihapus karena tidak ada di ERD
   - Perbarui README: database `potensi`, `php artisan migrate:fresh --seed`, dan port MySQL
     (XAMPP lokal di sini memakai **3308**; `.env.example` tetap 3306).

## Catatan perilaku yang berubah (beri tahu tim)

- **Login:** username mahasiswa = NIM, disimpan di `users.username`. Kolom password sekarang `password_hash`.
- **Pengajuan baru:** tidak bisa dibuat kalau masih ada pengajuan yang **ditolak**; mahasiswa harus resubmit
  (aturan `canSubmit()` di class diagram).
- **Tag skill:** form tetap memakai skill utama + pendukung, tapi ERD tidak membedakan keduanya. Saat
  resubmit, tag pertama ditampilkan sebagai skill utama.
- **`pemetaan_kompetensi` masih kosong,** jadi sekarang S_k = N_k (hanya dari kegiatan).
- **Seeder master data:** menolak berjalan kalau sudah ada pengajuan. Gunakan `migrate:fresh --seed`.
