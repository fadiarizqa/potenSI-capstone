# PotenSI — ERD dan Class Diagram v4 (Mermaid)

Mengikuti Master Data v1.3 · 15 Desember 2026

Diagram ini disusun dari nama tabel dan kolom yang tercatat di Catatan Kekurangan (schema_potensi.sql, perbaikan .mwb no. 1–10) dan kebutuhan perhitungan di Master Data v1.3. Konvensi: snake_case, `is_active`, schema `potensi` dengan charset utf8mb4, PK auto increment, dan nama FK unik `fk_<tabel>_<kolom>`.

## 1. Perubahan yang dibutuhkan Master Data v1.3

| Tabel | Perubahan | Alasan |
| --- | --- | --- |
| parameter_perhitungan | Tambah `alpha`, `ambang_kuat`, `ambang_terpenuhi`, `pembagi_t`, `f_tag_pendukung`; tetap satu baris `is_active` | Rumus S_k, status, dan N_k (Bagian 4, 9.2) |
| pemetaan_kompetensi | Kolom `kategori` (utama/pendukung/soft) dan `bobot` (f_m) | Pemetaan 131 baris (Bagian 7) |
| job_role_kompetensi | Simpan `frekuensi` dan `bobot`; back end menghitung w dari frekuensi | Bagian 4.1, P3-9 |
| kategori_kegiatan | Tambah `urutan`, `skor_maks`, `batas_per_kompetensi`, `rubrik` | Bagian 9.1 |
| tag_kegiatan | Kolom `peran` (utama/pendukung) dan `disetujui` | f_tag dan aturan relevansi (P3-8) |
| kegiatan_non_akademik | PK hanya `id_kegiatan`; tambah `jumlah_jam`, `capaian`, `relevan`, `skor`, `status_verifikasi` | Perbaikan .mwb no. 2; rubrik kegiatan |
| nilai_mata_kuliah | Kolom `sudah_diambil`; `nilai_huruf` boleh NULL | Aturan A_k |
| mata_kuliah | Kode singkat `kode_mk` (MK-APSI) + `kode_kurikulum` | Kunci seed v1.3 |
| job_profile | Tambah `kode_job_profile` (EISD-SE); `kode_peminatan` tidak UNIQUE | Seed v1.3; perbaikan .mwb no. 4 |
| dokumen | `id_kegiatan` boleh NULL; `ukuran_file_kb` | Perbaikan .mwb no. 7; P3-6 |
| pengajuan_profil | UNIQUE (`id_user`, `nomor_pengajuan`) | Perbaikan .mwb no. 5 |
| hasil_kecocokan | UNIQUE (`id_profil`, `peringkat`); tambah `v_hard`, `v_soft`, `layak`, `kompetensi_terpenuhi`, `jumlah_kompetensi` | Perbaikan .mwb no. 6; Bagian 4.6 |
| **profil_talenta** (baru) | Satu hasil hitung per pengajuan, mencatat parameter yang dipakai | Jejak audit perhitungan |
| **skor_kompetensi** (baru) | A_k, N_k, S_k, status per kompetensi | Bagian 4.3–4.6 |
| **gap_prioritas** (baru) | Maks 3 hard + 3 soft per job role | Bagian 4.6 |
| **skor_peminatan** (baru) | Skor = max V, rata-rata V sebagai pemecah seri | Bagian 4.7 |
| **lowongan_referensi**, **lowongan_kompetensi** (baru, opsional) | Menyimpan 45 lowongan dan kodenya (Lampiran A) | Jejak asal F; bisa diisi dari seed |

Tabel `skala_nilai` dipakai untuk konversi indeks (A = 4 … E = 0), lalu dibagi 4.

## 2. ERD

```mermaid
erDiagram
    %% ===== Akses & profil mahasiswa =====
    user {
        int id_user PK
        varchar(100) email UK
        varchar(255) password_hash
        enum role "mahasiswa | prodi"
        boolean is_active
        datetime created_at
    }
    mahasiswa {
        int id_mahasiswa PK
        int id_user FK,UK
        varchar(20) nim UK
        varchar(100) nama_lengkap
        smallint angkatan
        varchar(10) kode_peminatan FK "peminatan yang diambil, boleh NULL"
    }
    pengajuan_profil {
        int id_pengajuan PK
        int id_user FK "UNIQUE(id_user, nomor_pengajuan)"
        int nomor_pengajuan
        enum status "draft | diajukan | diverifikasi | ditolak"
        datetime diajukan_pada
        int diverifikasi_oleh FK "user prodi"
        datetime diverifikasi_pada
        text catatan_prodi
    }
    dokumen {
        int id_dokumen PK
        int id_pengajuan FK
        int id_kegiatan FK "NULL untuk KHS"
        enum jenis "khs | bukti_kegiatan"
        varchar(255) nama_file
        varchar(500) path_file
        int ukuran_file_kb "maks 5120"
        varchar(100) mime_type
        datetime diunggah_pada
    }

    %% ===== Master data (Master Data v1.3) =====
    peminatan {
        varchar(10) kode_peminatan PK "EISD, EDM, SAG, EIM, ERP"
        varchar(100) nama
        text deskripsi
    }
    job_profile {
        int id_job_profile PK "1-15"
        varchar(20) kode_job_profile UK "mis. EISD-SE"
        varchar(10) kode_peminatan FK
        varchar(100) nama
        text deskripsi
        boolean is_active
    }
    mata_kuliah {
        varchar(20) kode_mk PK "mis. MK-APSI"
        varchar(20) kode_kurikulum UK "Kurikulum 2024"
        varchar(150) nama
        tinyint sks
        tinyint semester
        varchar(10) kode_peminatan FK
    }
    skala_nilai {
        varchar(2) huruf PK "A, AB, B, BC, C, D, E"
        decimal indeks "DECIMAL(3,2); 4.00 ... 0.00"
    }
    kompetensi {
        varchar(20) kode_kompetensi PK "HS-xxx / SS-xxx"
        varchar(150) nama
        enum jenis "hard | soft"
        varchar(50) acuan "WEF / Ekstensi lokal"
        boolean is_active
    }
    pemetaan_kompetensi {
        varchar(20) kode_mk PK,FK
        varchar(20) kode_kompetensi PK,FK
        enum kategori "utama | pendukung | soft"
        decimal bobot "DECIMAL(3,2); f_m: 1.00 / 0.50 / 0.50"
    }
    job_role_kompetensi {
        int id_job_profile PK,FK
        varchar(20) kode_kompetensi PK,FK
        int frekuensi "F"
        decimal bobot "DECIMAL(5,4); w = F / SUM F, tampilan"
    }
    lowongan_referensi {
        int id_lowongan PK
        int id_job_profile FK
        varchar(200) posisi
        date tanggal_diambil
        varchar(500) link_sumber
        enum jenis_sumber "resmi | platform | agregator"
    }
    lowongan_kompetensi {
        int id_lowongan PK,FK
        varchar(20) kode_kompetensi PK,FK
        tinyint nilai_sifat "W=2, N=1, T=1"
    }
    kategori_kegiatan {
        varchar(10) kode_kategori PK "MAGANG ... SEMINAR"
        varchar(50) nama
        tinyint urutan
        tinyint skor_maks
        tinyint batas_per_kompetensi
        text rubrik
        boolean is_active
    }
    parameter_perhitungan {
        int id_parameter PK
        decimal alpha "DECIMAL(3,2); 0.60"
        decimal beta "DECIMAL(3,2); 0.60"
        decimal ambang_kelayakan "DECIMAL(3,2); 0.50"
        decimal ambang_kuat "DECIMAL(3,2); 0.75"
        decimal ambang_terpenuhi "DECIMAL(3,2); 0.50"
        tinyint pembagi_t "10"
        decimal f_tag_pendukung "DECIMAL(3,2); 0.50"
        boolean is_active "hanya 1 baris aktif"
        datetime created_at
    }

    %% ===== Input mahasiswa =====
    nilai_mata_kuliah {
        int id_pengajuan PK,FK
        varchar(20) kode_mk PK,FK
        varchar(2) nilai_huruf FK "NULL bila belum diambil"
        boolean sudah_diambil
    }
    kegiatan_non_akademik {
        int id_kegiatan PK
        int id_pengajuan FK
        varchar(10) kode_kategori FK
        varchar(200) nama_kegiatan
        varchar(150) penyelenggara
        date tanggal_mulai
        date tanggal_selesai
        smallint jumlah_jam "pelatihan"
        varchar(100) capaian "lomba: juara/finalis/peserta"
        boolean relevan "minimal 1 tag hard disetujui"
        tinyint skor "diisi Prodi sesuai rubrik"
        enum status_verifikasi "menunggu | diverifikasi | ditolak"
    }
    tag_kegiatan {
        int id_kegiatan PK,FK
        varchar(20) kode_kompetensi PK,FK
        enum peran "utama | pendukung"
        boolean disetujui
    }

    %% ===== Hasil perhitungan =====
    profil_talenta {
        int id_profil PK
        int id_pengajuan FK,UK
        int id_parameter FK "parameter yang dipakai"
        datetime dihitung_pada
    }
    skor_kompetensi {
        int id_profil PK,FK
        varchar(20) kode_kompetensi PK,FK
        decimal skor_akademik "DECIMAL(5,4); A_k, NULL bila tidak tersedia"
        decimal skor_kegiatan "DECIMAL(5,4); N_k"
        decimal skor_gabungan "DECIMAL(5,4); S_k"
        enum status "kuat | terpenuhi | belum"
    }
    hasil_kecocokan {
        int id_hasil PK
        int id_profil FK "UNIQUE(id_profil, peringkat)"
        int id_job_profile FK
        decimal v_hard "DECIMAL(5,4)"
        decimal v_soft "DECIMAL(5,4)"
        decimal v "DECIMAL(5,4)"
        boolean layak "V >= ambang"
        tinyint kompetensi_terpenuhi
        tinyint jumlah_kompetensi
        tinyint peringkat "1-15"
    }
    gap_prioritas {
        int id_hasil PK,FK
        varchar(20) kode_kompetensi PK,FK
        decimal gap "DECIMAL(5,4); w (1 - S)"
        tinyint urutan "maks 3 hard + 3 soft"
    }
    skor_peminatan {
        int id_profil PK,FK
        varchar(10) kode_peminatan PK,FK
        decimal skor "DECIMAL(5,4); max V"
        decimal rata_rata_v "DECIMAL(5,4); pemecah seri"
        tinyint peringkat
    }

    %% ===== Relasi =====
    user ||--o| mahasiswa : "dimiliki"
    user ||--o{ pengajuan_profil : "mengajukan"
    user |o--o{ pengajuan_profil : "memverifikasi"
    peminatan |o--o{ mahasiswa : "diambil"
    peminatan ||--|{ job_profile : "memiliki"
    peminatan ||--|{ mata_kuliah : "wajib"
    mata_kuliah ||--|{ pemetaan_kompetensi : "dipetakan"
    kompetensi ||--o{ pemetaan_kompetensi : "diajarkan"
    job_profile ||--|{ job_role_kompetensi : "membutuhkan"
    kompetensi ||--o{ job_role_kompetensi : "dibobot"
    job_profile ||--|{ lowongan_referensi : "diturunkan dari"
    lowongan_referensi ||--|{ lowongan_kompetensi : "dikode"
    kompetensi ||--o{ lowongan_kompetensi : "muncul"
    pengajuan_profil ||--o{ nilai_mata_kuliah : "berisi"
    mata_kuliah ||--o{ nilai_mata_kuliah : "dinilai"
    skala_nilai |o--o{ nilai_mata_kuliah : "indeks"
    pengajuan_profil ||--o{ kegiatan_non_akademik : "berisi"
    kategori_kegiatan ||--o{ kegiatan_non_akademik : "mengategorikan"
    kegiatan_non_akademik ||--|{ tag_kegiatan : "diberi tag"
    kompetensi ||--o{ tag_kegiatan : "ditandai"
    pengajuan_profil ||--o{ dokumen : "melampirkan"
    kegiatan_non_akademik |o--|| dokumen : "bukti"
    pengajuan_profil ||--o| profil_talenta : "menghasilkan"
    parameter_perhitungan ||--o{ profil_talenta : "dipakai"
    profil_talenta ||--|{ skor_kompetensi : "berisi"
    kompetensi ||--o{ skor_kompetensi : "dinilai"
    profil_talenta ||--|{ hasil_kecocokan : "menghasilkan 15"
    job_profile ||--o{ hasil_kecocokan : "dicocokkan"
    hasil_kecocokan ||--o{ gap_prioritas : "memiliki"
    kompetensi ||--o{ gap_prioritas : "kurang"
    profil_talenta ||--|{ skor_peminatan : "menghasilkan 5"
    peminatan ||--o{ skor_peminatan : "dinilai"
```

## 3. Class diagram

```mermaid
classDiagram
    direction LR

    %% ===== Akses & pengajuan =====
    class User {
        -int idUser
        -String email
        -String passwordHash
        -Role role
        -boolean isActive
        +login(email, password) boolean
        +logout() void
    }
    class Mahasiswa {
        -int idMahasiswa
        -String nim
        -String namaLengkap
        -int angkatan
        +ajukanProfil() PengajuanProfil
        +lihatHasilTerakhir() ProfilTalenta
    }
    class PengajuanProfil {
        -int idPengajuan
        -int nomorPengajuan
        -StatusPengajuan status
        -DateTime diajukanPada
        -DateTime diverifikasiPada
        -String catatanProdi
        +tambahNilai(mk, huruf, sudahDiambil) void
        +tambahKegiatan(k) void
        +unggahDokumen(d) void
        +ajukan() void
        +verifikasi(prodi, catatan) void
        +tolak(prodi, catatan) void
    }
    class Dokumen {
        -int idDokumen
        -JenisDokumen jenis
        -String namaFile
        -String pathFile
        -int ukuranFileKb
        -String mimeType
        +validateSize() boolean
    }

    %% ===== Master data =====
    class Peminatan {
        -String kodePeminatan
        -String nama
        -String deskripsi
    }
    class JobProfile {
        -int idJobProfile
        -String kodeJobProfile
        -String nama
        -boolean isActive
        +kebutuhan(jenis) List~KebutuhanKompetensi~
    }
    class MataKuliah {
        -String kodeMk
        -String kodeKurikulum
        -String nama
        -int sks
        -int semester
    }
    class SkalaNilai {
        -String huruf
        -decimal indeks
        +keNilai01() decimal
    }
    class Kompetensi {
        -String kodeKompetensi
        -String nama
        -JenisKompetensi jenis
        -String acuan
    }
    class PemetaanKompetensi {
        -KategoriPemetaan kategori
        -decimal bobot
    }
    class KebutuhanKompetensi {
        -int frekuensi
        -decimal bobot
        +hitungBobot(totalF) decimal
    }
    class LowonganReferensi {
        -int idLowongan
        -String posisi
        -Date tanggalDiambil
        -String linkSumber
        -JenisSumber jenisSumber
    }
    class KategoriKegiatan {
        -String kodeKategori
        -String nama
        -int urutan
        -int skorMaks
        -int batasPerKompetensi
        -String rubrik
    }
    class ParameterPerhitungan {
        -int idParameter
        -decimal alpha
        -decimal beta
        -decimal ambangKelayakan
        -decimal ambangKuat
        -decimal ambangTerpenuhi
        -int pembagiT
        -decimal fTagPendukung
        -boolean isActive
        +aktif()$ ParameterPerhitungan
    }

    %% ===== Input mahasiswa =====
    class NilaiMataKuliah {
        -String nilaiHuruf
        -boolean sudahDiambil
    }
    class KegiatanNonAkademik {
        -int idKegiatan
        -String namaKegiatan
        -String penyelenggara
        -Date tanggalMulai
        -Date tanggalSelesai
        -int jumlahJam
        -String capaian
        -boolean relevan
        -int skor
        -StatusVerifikasi statusVerifikasi
        +validasiTag() boolean
        +tentukanSkor(rubrik) int
    }
    class TagKegiatan {
        -PeranTag peran
        -boolean disetujui
        +faktorTag() decimal
    }

    %% ===== Hasil =====
    class ProfilTalenta {
        -int idProfil
        -DateTime dihitungPada
    }
    class SkorKompetensi {
        -decimal skorAkademik
        -decimal skorKegiatan
        -decimal skorGabungan
        -StatusKompetensi status
    }
    class HasilKecocokan {
        -int idHasil
        -decimal vHard
        -decimal vSoft
        -decimal v
        -boolean layak
        -int kompetensiTerpenuhi
        -int jumlahKompetensi
        -int peringkat
    }
    class GapPrioritas {
        -decimal gap
        -int urutan
    }
    class SkorPeminatan {
        -decimal skor
        -decimal rataRataV
        -int peringkat
    }

    %% ===== Service =====
    class PerhitunganService {
        <<service>>
        +hitungProfil(pengajuan) ProfilTalenta
        -hitungSkorAkademik(nilai, kompetensi) decimal
        -hitungSkorKegiatan(kegiatan, kompetensi) decimal
        -gabungkanSkor(aK, nK, alpha) decimal
        -tentukanStatus(sK) StatusKompetensi
        -hitungV(job, skor, beta) HasilKecocokan
        -hitungGap(job, skor) List~GapPrioritas~
        -hitungSkorPeminatan(hasil) List~SkorPeminatan~
    }
    class BobotService {
        <<service>>
        +hitungBobot(job, jenis) Map~Kompetensi, decimal~
        +validasiTotalBobot(job) boolean
    }

    %% ===== Enum =====
    class Role { <<enumeration>> MAHASISWA PRODI }
    class StatusPengajuan { <<enumeration>> DRAFT DIAJUKAN DIVERIFIKASI DITOLAK }
    class StatusVerifikasi { <<enumeration>> MENUNGGU DIVERIFIKASI DITOLAK }
    class JenisDokumen { <<enumeration>> KHS BUKTI_KEGIATAN }
    class JenisKompetensi { <<enumeration>> HARD SOFT }
    class KategoriPemetaan { <<enumeration>> UTAMA PENDUKUNG SOFT }
    class PeranTag { <<enumeration>> UTAMA PENDUKUNG }
    class StatusKompetensi { <<enumeration>> KUAT TERPENUHI BELUM }
    class JenisSumber { <<enumeration>> RESMI PLATFORM AGREGATOR }

    %% ===== Relasi =====
    User "1" -- "0..1" Mahasiswa : profil akun
    User "1" -- "0..*" PengajuanProfil : mengajukan
    Mahasiswa "0..*" --> "0..1" Peminatan : diambil
    PengajuanProfil "1" *-- "0..*" NilaiMataKuliah
    PengajuanProfil "1" *-- "0..*" KegiatanNonAkademik
    PengajuanProfil "1" *-- "0..*" Dokumen
    KegiatanNonAkademik "1" *-- "1..6" TagKegiatan
    KegiatanNonAkademik "0..1" -- "1" Dokumen : bukti
    KegiatanNonAkademik "0..*" --> "1" KategoriKegiatan
    TagKegiatan "0..*" --> "1" Kompetensi
    NilaiMataKuliah "0..*" --> "1" MataKuliah
    NilaiMataKuliah "0..*" --> "0..1" SkalaNilai
    Peminatan "1" o-- "3" JobProfile
    Peminatan "1" o-- "3..5" MataKuliah
    MataKuliah "1" -- "1..*" PemetaanKompetensi
    PemetaanKompetensi "0..*" --> "1" Kompetensi
    JobProfile "1" *-- "1..*" KebutuhanKompetensi
    KebutuhanKompetensi "0..*" --> "1" Kompetensi
    JobProfile "1" o-- "3" LowonganReferensi : sumber bobot
    PengajuanProfil "1" -- "0..1" ProfilTalenta : menghasilkan
    ProfilTalenta "0..*" --> "1" ParameterPerhitungan : memakai
    ProfilTalenta "1" *-- "1..*" SkorKompetensi
    ProfilTalenta "1" *-- "15" HasilKecocokan
    ProfilTalenta "1" *-- "5" SkorPeminatan
    SkorKompetensi "0..*" --> "1" Kompetensi
    HasilKecocokan "0..*" --> "1" JobProfile
    HasilKecocokan "1" *-- "0..6" GapPrioritas
    GapPrioritas "0..*" --> "1" Kompetensi
    SkorPeminatan "0..*" --> "1" Peminatan
    PerhitunganService ..> ParameterPerhitungan : membaca
    PerhitunganService ..> BobotService : memakai
    PerhitunganService ..> ProfilTalenta : membuat
    BobotService ..> KebutuhanKompetensi : membaca F
```

## 4. Catatan implementasi

- Perhitungan dijalankan `PerhitunganService.hitungProfil()` setelah pengajuan diverifikasi Prodi. Urutannya: bobot → A_k → N_k → S_k → V, kelayakan, gap, status → skor peminatan (Bagian 4.8).
- `BobotService` menghitung w = frekuensi ÷ ΣF per job role per jenis. Kolom `bobot` hanya untuk tampilan.
- Hanya kegiatan `status_verifikasi = diverifikasi` yang dihitung. Tag dengan `disetujui = false` tidak dihitung.
- Validasi di back end: tepat 1 tag utama + maks 2 pendukung per jenis skill per kegiatan; satu baris `parameter_perhitungan` aktif; ukuran file maks 5 MB.
- Seed: isi tabel master dari *PotenSI_Seed_Master_Data_v1.3.json*. Id diberikan database; relasi memakai kode teks.
