# Perbaikan Persiapan UAT (16 Des 2026)

Dokumen ini mencatat perbaikan sistem PotenSI yang dikerjakan untuk mempersiapkan UAT. Isinya menjadi acuan untuk
memperbarui ERD, class diagram, use case, activity diagram, dan bab pengujian di laporan.
Semua perubahan sudah digabung ke branch `Fadia`. Tabel di bawah berisi gelombang pertama; gelombang kedua ada di
bagian 9 dan gelombang ketiga di bagian 10.

| No. | Catatan | Hasil |
|---|---|---|
| 1 | Data akademik cukup indeks (KHS tidak memuat nilai angka) | Input nilai angka dihapus; hanya indeks huruf |
| 2 | Prodi memvalidasi data akademik dulu; kalau belum disetujui, tidak bisa tes kecocokan | Verifikasi data akademik terpisah, dengan status sendiri |
| 3 | Data akademik yang sudah disetujui otomatis dipakai; pembaruan indeks lewat Profil | Halaman **Profil Saya** dan pengingat di dashboard, form pengajuan, dan resubmit. Resubmit hanya menampilkan data akademik |
| 4 | Durasi magang tidak dicek terhadap tanggal | Tingkat magang harus cocok dengan durasi tanggal; tanggal mulai tidak boleh di masa depan |
| 5 | Elemen yang bisa diklik tidak menampilkan kursor pointer | Kursor pointer di semua tombol, tab, select, checkbox, dan unggah file |
| 6 | Tampilan mobile tidak punya navigasi | Navigasi bawah di layar kecil, header ringkas, stepper/tab/kartu tidak meluber |
| 7 | Blur popup berlebihan | Blur latar 2px dan gelap 35% (sebelumnya blur-md, 45%) |
| 8 | Mahasiswa bisa mengganti foto profil, dan perubahan didokumentasikan | Unggah/ganti/hapus foto profil, plus dokumen ini |
| 9 | Web terlihat monoton | Gerak halus (kartu muncul berurutan, grafik digambar, angka menghitung naik), sapaan, dan pintasan antrean |

---

## 1. Perubahan database (ERD)

Dua migration tambahan. Keduanya hanya menambah kolom; tidak ada tabel atau kolom lama yang dihapus.

**`2026_12_16_000000_add_verifikasi_akademik_to_mahasiswa`**: tabel `mahasiswa`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `status_akademik` | VARCHAR(25), default `MENUNGGU_VERIFIKASI` | `MENUNGGU_VERIFIKASI` / `TERVERIFIKASI` / `DITOLAK` (nilai sama dengan `pengajuan_profil.status`) |
| `catatan_akademik` | TEXT NULL | Catatan Prodi saat menolak; dikosongkan saat mahasiswa mengirim ulang |
| `tanggal_pengajuan_akademik` | DATETIME NULL | Waktu terakhir mahasiswa mengirim data akademik |
| `tanggal_verifikasi_akademik` | DATETIME NULL | Waktu Prodi menyetujui/menolak; dasar pengingat semester baru |

Data lama: mahasiswa yang sudah punya pengajuan **TERVERIFIKASI** otomatis berstatus `TERVERIFIKASI`
(tanggal = verifikasi terakhir). Mahasiswa lain berstatus `MENUNGGU_VERIFIKASI` dan masuk antrean Prodi.

**`2026_12_16_000001_add_foto_profil_to_mahasiswa`**: tabel `mahasiswa`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `foto_profil` | VARCHAR(255) NULL | Path file di disk privat (`storage/app/private/foto-profil/`) |

**Kolom yang tidak lagi diisi:** `nilai_registrasi.nilai_angka` dan `nilai_mata_kuliah.nilai_angka`
tetap ada, tetapi selalu `NULL` untuk data baru (catatan no. 1). Rumus perhitungan sejak awal
hanya memakai `indeks`, jadi hasil perhitungan tidak berubah.

Potongan Mermaid untuk `docs/diagrams/PotenSI_ERD.mmd` (sesuaikan nama entitas dengan diagrammu):

```mermaid
erDiagram
    mahasiswa {
        int id_user PK,FK
        varchar(15) nim UK
        varchar(100) nama_lengkap
        varchar(255) foto_profil "NULL, path foto profil"
        decimal(3_2) ipk "dihitung dari indeks x SKS"
        smallint jumlah_sks
        varchar(25) status_akademik "MENUNGGU_VERIFIKASI | TERVERIFIKASI | DITOLAK"
        text catatan_akademik "NULL"
        datetime tanggal_pengajuan_akademik "NULL"
        datetime tanggal_verifikasi_akademik "NULL"
    }
    nilai_registrasi {
        int id_user FK
        varchar kode_mk FK
        varchar(2) indeks "A | AB | B | BC | C | D | E"
        tinyint nilai_angka "tidak dipakai lagi (NULL)"
        boolean sudah_diambil
    }
    mahasiswa ||--o{ nilai_registrasi : "data akademik"
    mahasiswa ||--o| dokumen_registrasi : "KHS terbaru"
```

---

## 2. Perubahan class diagram

**Kelas `Mahasiswa`**: atribut dan method baru:

```mermaid
classDiagram
    class Mahasiswa {
        -String fotoProfil
        -StatusPengajuan statusAkademik
        -String catatanAkademik
        -DateTime tanggalPengajuanAkademik
        -DateTime tanggalVerifikasiAkademik
        +akademikTerverifikasi() bool
        +akademikMenunggu() bool
        +ajukanAkademik() void
        +setujuiAkademik(admin) void
        +tolakAkademik(admin, catatan) void
        +perluPerbaruiAkademik() bool
        +fotoUrl() String
    }
    class ProfilController {
        +show()
        +editAkademik()
        +simpanAkademik()
        +simpanFoto()
        +hapusFoto()
    }
    class VerifikasiAkademikController {
        +index()
        +show(mahasiswa)
        +setujui(mahasiswa)
        +tolak(mahasiswa)
        +khs(mahasiswa)
    }
    class FotoProfilController {
        +__invoke(mahasiswa)
    }
    ProfilController ..> Mahasiswa
    VerifikasiAkademikController ..> Mahasiswa
    FotoProfilController ..> Mahasiswa
```

Perubahan pada kelas yang sudah ada:

- `ProfilKarierController`: `tolakJikaAkademikBelumDisetujui()` dan `pesanAkademik()`. Simpan profil dan submit ditolak kalau data akademik belum `TERVERIFIKASI`.
- `ResubmitController::simpan()`: tidak lagi memvalidasi atau menyimpan data akademik. Data akademik terbaru yang sudah disetujui disalin ke pengajuan (`DataAkademik::salinKePengajuan`).
- `DataAkademik::validasi()`: hanya membaca `indeks[]`; aturan `nilai[]` dihapus.
- `ValidasiKegiatan`: `cekDurasiMagang()` dan `labelDurasi()`; `tanggal_mulai` harus ≤ hari ini.
- `RegisterAcademicController::store()`: memanggil `ajukanAkademik()` setelah menyimpan data akademik.

---

## 3. Aturan bisnis baru

| Kode | Aturan |
|---|---|
| BR-AKD-1 | Data akademik (indeks MK, jumlah SKS, KHS) diverifikasi Prodi **terpisah** dari pengajuan profil karier. |
| BR-AKD-2 | Mahasiswa hanya bisa membuat pengajuan baru **atau** resubmit kalau `status_akademik = TERVERIFIKASI`. |
| BR-AKD-3 | Setiap kali mahasiswa mengisi/memperbarui data akademik (registrasi atau halaman Profil), status kembali `MENUNGGU_VERIFIKASI`. |
| BR-AKD-4 | Prodi wajib mengisi catatan (min. 10 karakter) saat menolak data akademik. Keputusan yang sudah dibuat tidak bisa diubah. |
| BR-AKD-5 | Pengajuan selalu memakai salinan data akademik terbaru yang sudah disetujui (snapshot di `nilai_mata_kuliah` + dokumen KHS). |
| BR-AKD-6 | Pengingat "semester baru" muncul kalau data akademik terakhir disetujui pada semester yang lebih awal dari semester berjalan. |
| BR-KEG-5 | Kegiatan MAGANG dengan tingkat "≥ 3 bulan" atau "< 3 bulan" wajib punya tanggal selesai, dan durasinya harus cocok: selesai ≥ mulai + 3 bulan kalender untuk skor 5, dan kurang dari itu untuk skor 4. Batasnya ada di `config/potensi.php` (`durasi_magang`). |
| BR-KEG-6 | Tanggal mulai kegiatan tidak boleh setelah hari ini. |
| BR-FOT-1 | Foto profil JPG/PNG/WEBP, maks. 2 MB, min. 64×64 px. Hanya pemiliknya dan admin prodi yang bisa melihat. |

---

## 4. Use case dan alur (activity)

Use case baru:

- **Mahasiswa:** *Perbarui data akademik* (lewat Profil Saya) dan *Kelola foto profil*.
- **Admin Prodi:** *Verifikasi data akademik* (setujui / tolak dengan catatan).
- *Ajukan profil karier* dan *Resubmit* sekarang punya prasyarat (include/extend) *data akademik disetujui*.

```mermaid
flowchart TD
    A[Registrasi: isi indeks + KHS] --> B{{status_akademik = MENUNGGU}}
    P[Profil Saya: perbarui indeks/KHS] --> B
    B --> C{Prodi memeriksa}
    C -- Setujui --> D{{TERVERIFIKASI}}
    C -- Tolak + catatan --> E{{DITOLAK}}
    E --> P
    D --> F[Profil Karier: peminatan, job profile]
    F --> G[Langkah Akademik: tampil otomatis, read-only]
    G --> H[Non-akademik: kegiatan]
    H --> I[Pengajuan MENUNGGU → Prodi verifikasi pengajuan]
    I -- Ditolak --> J[Resubmit: profil & kegiatan saja]
    J --> I
    D -. semester baru .-> P
```

---

## 5. Halaman dan route baru

| Route | Halaman |
|---|---|
| `GET /mahasiswa/profil` | Profil Saya (identitas, foto, data akademik + status) |
| `GET/POST /mahasiswa/profil/akademik` | Form perbarui data akademik (kirim ke Prodi) |
| `POST/DELETE /mahasiswa/profil/foto` | Unggah/ganti dan hapus foto profil |
| `GET /foto-profil/{mahasiswa}` | Menampilkan foto (pemilik dan admin prodi) |
| `GET /prodi/verifikasi-akademik` | Daftar data akademik (tab Menunggu / Disetujui / Ditolak / Semua, cari nama/NIM) |
| `GET /prodi/verifikasi-akademik/{mahasiswa}` | Detail data akademik + KHS, tombol Setujui / Tolak |
| `POST .../setujui`, `POST .../tolak` | Keputusan Prodi |

Menu baru: **Profil Saya** (mahasiswa) dan **Akademik** (Prodi). Di layar < 1024 px menu tampil
sebagai navigasi bawah.

---

## 6. Dampak ke pengujian (bab pengujian di laporan)

Total tes otomatis: **102 lolos** (sebelumnya 90).

Skenario black-box yang **berubah**:

| ID | Sebelumnya | Sekarang |
|---|---|---|
| REG-03 | Nilai diisi tanpa indeks → "Pilih indeks untuk nilai ini." | Input nilai dihapus. Diganti: indeks tidak valid (mis. `X`) → "Indeks tidak valid." |
| RES-01 | Resubmit sekaligus memperbaiki nilai/IPK/SKS | Resubmit hanya mengubah peminatan/job profile dan kegiatan; data akademik yang dikirim lewat form resubmit diabaikan |
| (alur) | Tolak → resubmit dengan nilai baru → verifikasi | Tolak → perbarui indeks di Profil → resubmit **ditolak** selama akademik menunggu → Prodi setujui akademik → resubmit → verifikasi (angka hasil perhitungan sama) |

Kasus uji **baru** (usulan ID untuk laporan):

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| AKD-01 | Mahasiswa baru registrasi lalu membuka Profil Karier | Banner "sedang diverifikasi Prodi"; simpan profil ditolak |
| AKD-02 | Prodi menyetujui data akademik | Status TERVERIFIKASI; mahasiswa bisa mengajukan; keputusan tidak bisa diubah lagi |
| AKD-03 | Prodi menolak tanpa catatan / catatan < 10 karakter | Ditolak dengan pesan validasi |
| AKD-04 | Prodi menolak dengan catatan; mahasiswa memperbaiki di Profil | Catatan tampil di dashboard; setelah dikirim ulang status MENUNGGU, catatan dikosongkan, IPK dihitung ulang |
| AKD-05 | Data akademik disetujui di semester sebelumnya | Pengingat "Sudah semester baru" tampil di dashboard |
| MAG-01 | Magang 1 Jan–1 Apr (tepat 3 bulan), pilih "≥ 3 bulan" | Diterima |
| MAG-02 | Magang 1 Jan–31 Mar, pilih "≥ 3 bulan" | Ditolak: "Durasi magang 2 bulan 30 hari, kurang dari 3 bulan…" |
| MAG-03 | Magang ≥ 3 bulan tetapi pilih "< 3 bulan" | Ditolak |
| MAG-04 | Magang tingkat 4/5 tanpa tanggal selesai | Ditolak; tingkat "tidak relevan" boleh tanpa tanggal selesai |
| KEG-05 | Tanggal mulai kegiatan setelah hari ini | Ditolak: "Tanggal mulai tidak boleh setelah hari ini." |
| FOT-01 | Unggah, ganti, lihat, hapus foto profil | Foto lama terhapus saat diganti; admin prodi bisa melihat |
| FOT-02 | Unggah PDF / gambar > 2 MB; mahasiswa lain membuka foto | Ditolak dengan pesan; akses foto mahasiswa lain 403 |

File tes: `tests/Feature/VerifikasiAkademikTest.php`, `ValidasiMagangTest.php`, `FotoProfilTest.php`,
serta penyesuaian di `PengujianSistemTest.php`, `AlurPengajuanTest.php`, dan `AuthRegistrasiTest.php`.

---

## 7. Perubahan tampilan (tanpa mengubah alur layar tim)

- **Kursor pointer** untuk tombol, tab, select, checkbox/radio, input tanggal, dan area unggah file. Elemen nonaktif memakai kursor `not-allowed`.
- **Mobile:** navigasi bawah (ikon + label pendek), header ringkas (logo, judul, avatar, logout), stepper lebih kecil, tab filter bisa digeser, daftar kegiatan tidak terpotong. Kartu ringkasan dashboard menyesuaikan di tablet/laptop.
- **Popup:** latar blur 2px, gelap 35%.
- **Gerak halus:** isi halaman muncul berurutan; grafik donut/ring digambar; bilah persentase tumbuh dari kiri; angka besar dashboard menghitung naik; tombol sedikit mengecil saat ditekan; kartu daftar sedikit terangkat saat disorot. Semua dimatikan kalau perangkat memakai pengaturan *reduce motion*.
- **Dashboard:** sapaan sesuai waktu WIB. Di dashboard Prodi ada pintasan "N data akademik menunggu" dan "N pengajuan menunggu".
- **Aksen warna peminatan** pada label peminatan di daftar approval (warna dari `config/potensi.php`).

---

## 8. Catatan deploy

- Push ke `Fadia` menjalankan `php artisan migrate --force` otomatis, sehingga kedua migration terpasang dan data lama diisi statusnya (lihat bagian 1).
- Setelah deploy, mahasiswa yang **belum** punya pengajuan terverifikasi akan berstatus *menunggu verifikasi akademik*. Prodi perlu menyetujui data akademik mereka di menu **Akademik** sebelum mereka bisa mengajukan.
- **Temuan (belum diubah):** `config/app.php` memakai timezone `UTC`, jadi tanggal yang tampil 7 jam di belakang WIB. Sapaan dashboard sudah memakai WIB. Mengganti timezone aplikasi ke `Asia/Jakarta` akan menggeser tampilan data yang sudah tersimpan, jadi perlu diputuskan tersendiri.

---

## 9. Perbaikan lanjutan (gelombang kedua)

| No. | Catatan | Hasil |
|---|---|---|
| L1 | Dashboard berantakan di layar laptop | Kartu ringkasan menata ulang di 1024–1536 px. Dashboard mahasiswa: 3 kolom mulai 1344 px, di bawahnya hero penuh lalu 2 kartu. Dashboard Prodi: dua kartu angka ditumpuk di samping kartu status. Breakpoint memakai rem karena varian `min-[…px]` di Tailwind v4 kalah urutan dari `md:` |
| L2 | SKS harus otomatis dari indeks MK | Jumlah SKS = Σ SKS MK yang diisi indeksnya, dihitung seperti IPK. Kolom SKS di form jadi baca-saja |
| L3 | KHS lama hilang saat edit data akademik | KHS yang sudah dikirim tampil sebagai kartu file dan **tetap dipakai**. Kotak unggah baru muncul hanya setelah "Ganti file" (bisa dibatalkan) |
| L4 | Nama menu approval ambigu | Menu Prodi menjadi **Approval Akademik** dan **Approval Kecocokan** (navigasi bawah: "Akademik" / "Kecocokan") |
| L5 | Grafik status akademik; Prodi tidak boleh melihat data akademik yang belum disetujui | Kartu "Status data mahasiswa" berisi dua bilah, yaitu data akademik dan pengajuan kecocokan. Di detail Data Mahasiswa, IPK/SKS terbaru disembunyikan dan diganti pemberitahuan + tautan ke Approval Akademik selama belum disetujui |
| L6 | Bilah status bisa di-hover | Tooltip berisi nama status, warna, jumlah, dan persentase (juga pada segmen donut) |
| L7 | Pagination | Sudah ada sebelumnya: Approval Akademik, Approval Kecocokan, dan Data Mahasiswa menampilkan 10 data per halaman |
| L8 | Perhitungan hanya MK wajib peminatan terpilih; label "Belum diambil" ambigu | **Semua MK yang sudah diambil** disalin ke pengajuan dan ikut dihitung (lihat 9.2). Pengajuan lama menandai MK yang tidak tersalin sebagai "Tidak dihitung di pengajuan ini" |
| L9 | Radar bisa di-hover | Titik dan label tiap sumbu menampilkan skor mahasiswa dan kebutuhan job profile (bobot relatif) |

### 9.1 Dampak ke ERD dan class diagram

- `mahasiswa.jumlah_sks` sekarang **turunan**, yaitu Σ `mata_kuliah.sks` untuk MK dengan `nilai_registrasi.sudah_diambil = 1`. Tidak ada kolom baru.
- `nilai_mata_kuliah` per pengajuan berisi **semua 20 MK** (dulu hanya MK peminatan terpilih).
- `DataAkademik`: method baru `hitungSks(nilai, mataKuliah) int`. `validasi()` tidak lagi menerima `sks_diambil`. `salinKePengajuan()` menyalin semua MK.

### 9.2 Aturan bisnis yang berubah

| Kode | Aturan |
|---|---|
| BR-AKD-7 | Jumlah SKS dihitung sistem dari MK yang diisi indeksnya; mahasiswa tidak mengisinya. *(Menggantikan aturan review no. 6: "SKS minimal = total SKS MK yang diisi".)* |
| BR-AKD-8 | Saat memperbarui data akademik, KHS lama tetap dipakai kecuali mahasiswa memilih "Ganti file". |
| BR-AKD-9 | Data Mahasiswa (Prodi) hanya menampilkan IPK/SKS terbaru kalau data akademik sudah disetujui. |
| BR-HIT-1 | Skor akademik A_k memakai **semua MK yang sudah diambil** dan dipetakan ke kompetensi k, apa pun peminatannya. Ini sesuai rumus di `PotenSI_Master_Data.md` 4.3. Rumus dan bobot tidak berubah; yang berubah hanya MK yang disalin ke pengajuan. Pengajuan yang dibuat sebelum perubahan ini tidak dihitung ulang. |

### 9.3 Dampak ke pengujian

Total tes otomatis: **103 lolos**.

| Tes | Sebelumnya | Sekarang |
|---|---|---|
| `AuthRegistrasiTest::test_jumlah_sks_minimal_total_sks_mata_kuliah_yang_diisi` | SKS 6 untuk MK 7 SKS → ditolak | Diganti `test_jumlah_sks_dihitung_dari_mata_kuliah_yang_diisi`: kiriman SKS diabaikan, tersimpan 7 |
| `AuthRegistrasiTest::test_registrasi_dua_langkah…` | `jumlah_sks` = 60 (isian) | `jumlah_sks` = 7 (4 + 3 SKS MK yang diisi) |
| `AlurPengajuanTest::test_submit_menyimpan_pengajuan…` | Pengajuan EISD berisi 4 MK EISD | Berisi 20 MK, identik dengan data akademik yang disetujui |
| `AlurPengajuanTest::test_resubmit…ganti_peminatan…` | Ganti ke EDM → 4 MK EDM | Ganti ke EDM → tetap 20 MK (tes diganti nama: `…tetap_menyalin_semua_mk`) |
| `VerifikasiAkademikTest` | — | Ditambah: KHS lama tetap tersimpan setelah update tanpa unggahan; grafik status akademik; data belum disetujui disembunyikan |

Usulan kasus uji black-box baru: **AKD-06** (SKS otomatis), **AKD-07** (KHS lama tetap dipakai / diganti), **AKD-08** (Data Mahasiswa menyembunyikan data akademik yang menunggu), **DSH-05** (tooltip bilah status dan radar), **HIT-02** (MK peminatan lain ikut dihitung).

## 10. Perbaikan lanjutan (gelombang ketiga)

Semua perubahan di bagian ini sudah di-deploy ke potensi.online (commit terakhir `871a763`).

| No. | Catatan | Hasil |
|---|---|---|
| L10 | Kompetensi yang sudah terpenuhi tidak tampil; yang tampil hanya gap | Kartu "Gap prioritas" diganti menjadi **"Kompetensi terpenuhi · {job profile}"** yang hanya berisi kompetensi berstatus Terpenuhi atau Kuat (lihat 10.1) |
| L11 | Jangan pakai kata "layak" dan "cocok" | Kata itu dihapus atau diganti di tampilan (lihat 10.2) |
| L12 | Tiap angkatan punya 10 kelas reguler dan 1 kelas internasional; hapus teks "Label sumbu" di grafik peminatan per kelas | Kelas menjadi SI-NN-01 s.d. SI-NN-10 ditambah SI-NN-INT (lihat 10.3) |

### 10.1 Kartu kompetensi di dashboard

Perubahan ini melewati tiga tahap. Yang berlaku sekarang adalah tahap 3.

| Tahap | Commit | Isi kartu |
|---|---|---|
| 1 | `a7853b9` | Dua kelompok: "Belum terpenuhi" (gap prioritas) dan "Sudah terpenuhi" |
| 2 | `331a8cf` | Gap yang tampil hanya kompetensi yang punya bukti (MK terpetakan sudah diambil atau ada kegiatan pendukung) |
| 3 | `5c559a9` | **Hanya kompetensi yang sudah terpenuhi.** Gap tidak ditampilkan lagi |

Aturan tampilan yang berlaku:

- Sumber datanya kompetensi kebutuhan job profile yang dipilih mahasiswa (`job_role_kompetensi`), bukan semua 51 kompetensi. Contoh Software Engineer: 21 kompetensi (13 hard skill, 8 soft skill).
- Yang ditampilkan hanya kompetensi dengan status `KUAT` atau `TERPENUHI` di `skor_kompetensi` (skor ≥ `ambang_terpenuhi`, 50%). Badge menulis "Kuat" atau "Terpenuhi".
- Urutan: hard skill lalu soft skill, masing-masing dari bobot terbesar. Enam pertama tampil, sisanya di "Lihat N lainnya".
- Berlaku di dashboard mahasiswa dan di tab ringkasan detail Data Mahasiswa (Prodi).
- **Perhitungan tidak berubah.** Tabel `gap_prioritas` tetap diisi saat perhitungan (maks. 3 hard + 3 soft); hanya tidak ditampilkan.

Belum diputuskan: apakah kompetensi yang hanya disebut di 1 lowongan referensi (misalnya Komunikasi, Leadership, Dependability untuk Software Engineer) tetap ditampilkan. Pilihannya: (a) hanya kompetensi yang disebut di minimal 2 lowongan, atau (b) hanya 3 hard + 3 soft dengan bobot terbesar.

### 10.2 Istilah "layak" dan "cocok"

| Lokasi | Sebelumnya | Sekarang |
|---|---|---|
| Hasil kecocokan (2 tempat) | Lencana "layak" | Dihapus |
| Ring di kartu hero dashboard mahasiswa | "kecocokan · layak" | "kecocokan" |
| Kartu angka dashboard Prodi | "Layak ≥ 1 job role" | "Skor ≥ 50% di minimal 1 job role" |
| Tab Kecenderungan job role (Prodi) | "Paling cocok" | "Skor tertinggi" |
| Pesan kosong di daftar (Status Verifikasi, Approval Kecocokan, Data Mahasiswa, Approval Akademik) | "… yang cocok dengan filter" | "… yang sesuai dengan filter" |
| Petunjuk Approval Akademik | "Cocokkan indeks … dengan KHS" | "Periksa indeks mata kuliah terhadap KHS mahasiswa" |

Kata **"kecocokan"** tetap dipakai karena itu nama fitur dan menu (misalnya "Approval Kecocokan", "Hasil kecocokan"). Nama kolom dan method di kode (`layak`, `isEligible()`, `ambang_kelayakan`) tidak diubah, jadi ERD dan class diagram tidak terdampak.

### 10.3 Kelas per angkatan

- `config/potensi.php`: `kelas.jumlah_per_angkatan` 4 → **10**, ditambah `kelas.kode_internasional` = `INT`.
- `RegisterController::kelasUntuk(angkatan)` mengembalikan 11 kelas, contoh angkatan 2023: SI-47-01 … SI-47-10, SI-47-INT. Nomor kelas tetap mengikuti rumus lama (2022 → 46, naik 1 per angkatan).
- Daftar ini dipakai di form registrasi (dropdown dan validasi) serta grafik "Peminatan per kelas" di dashboard Prodi.
- Grafik: teks "Label sumbu: nomor kelas SI-NN-xx" dihapus. Nama kelas ditulis langsung di bawah batang dalam dua baris ("SI-46" / "01"), dan tooltip batang berisi nama kelas, jumlah mahasiswa, serta rincian per peminatan.
- Tidak ada perubahan database. Kolom `mahasiswa.kelas` (varchar 20) cukup untuk "SI-47-INT".

Aturan bisnis baru:

| Kode | Aturan |
|---|---|
| BR-REG-5 | Kelas mahasiswa harus salah satu dari 10 kelas reguler (SI-NN-01 s.d. SI-NN-10) atau kelas internasional SI-NN-INT pada angkatannya. |

### 10.4 Dampak ke pengujian

Total tes otomatis: **104 lolos**.

| Tes | Perubahan |
|---|---|
| `AlurPengajuanTest::test_dashboard_mengacu…` | Memeriksa judul "Kompetensi terpenuhi ·" dan bahwa "Belum terpenuhi" tidak tampil |
| `AlurPengajuanTest::test_alur_tolak_resubmit…` | Kartu berisi tepat 6 kompetensi (Kuat 1 + Terpenuhi 5) dan tidak ada satu pun kompetensi gap. Asersi perhitungan (6 gap tersimpan) tetap |
| `PengujianSistemTest::test_dsh_01…` | Mencari "Kompetensi terpenuhi · Software Engineer" (dulu "Gap prioritas · Software Engineer") |
| `AuthRegistrasiTest` (baru) | `test_setiap_angkatan_punya_sepuluh_kelas_reguler_dan_satu_kelas_internasional`: daftar 11 kelas, SI-47-INT diterima, SI-47-11 dan SI-48-INT (angkatan lain) ditolak |

Perubahan di tabel black-box laporan:

- **DSH-01**: hasil yang diharapkan "kartu Gap prioritas · Software Engineer tampil" → "kartu **Kompetensi terpenuhi · Software Engineer** tampil, hanya berisi kompetensi Terpenuhi/Kuat".
- Usulan kasus baru **REG-06**: registrasi dengan kelas SI-NN-INT berhasil; kelas di luar daftar ditolak.
- Usulan kasus baru **DSH-06**: grafik Peminatan per kelas menampilkan 11 kelas dan tooltip per batang.

### 10.5 Commit

| Commit | Isi |
|---|---|
| `a7853b9` | Gap kompetensi juga menampilkan yang sudah terpenuhi; istilah "layak"/"cocok" diganti |
| `fa94907` | Merapikan komentar dan baris kosong (tanpa perubahan logika) |
| `331a8cf` | Gap hanya kompetensi yang punya bukti |
| `5c559a9` | Kartu kompetensi hanya menampilkan yang sudah terpenuhi |
| `871a763` | Kelas per angkatan: 10 reguler + 1 internasional |
