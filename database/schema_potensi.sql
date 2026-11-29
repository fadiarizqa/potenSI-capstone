-- =====================================================================
-- Schema PotenSI — MySQL 8 / MariaDB 10.6+
-- Mengikuti docs/diagrams/erd.mmd (final, 29 Nov 2026). Nama database: potensi.
-- Semua nama constraint FK unik (fk_<tabel>_<kolom>), wajib di MySQL.
-- Jalankan file ini dulu, lalu master_data_potensi.sql.
-- =====================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS potensi DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE potensi;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS hasil_kecocokan;
DROP TABLE IF EXISTS skor_kompetensi;
DROP TABLE IF EXISTS profil_talenta;
DROP TABLE IF EXISTS dokumen;
DROP TABLE IF EXISTS kegiatan_kompetensi;
DROP TABLE IF EXISTS kegiatan_non_akademik;
DROP TABLE IF EXISTS nilai_mata_kuliah;
DROP TABLE IF EXISTS pengajuan_profil;
DROP TABLE IF EXISTS parameter_perhitungan;
DROP TABLE IF EXISTS kategori_kegiatan_skor;
DROP TABLE IF EXISTS kategori_kegiatan;
DROP TABLE IF EXISTS job_role_kompetensi;
DROP TABLE IF EXISTS pemetaan_kompetensi;
DROP TABLE IF EXISTS kompetensi;
DROP TABLE IF EXISTS mata_kuliah;
DROP TABLE IF EXISTS job_profile;
DROP TABLE IF EXISTS peminatan;
DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Akun dan Pengguna
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id_user        INT          NOT NULL AUTO_INCREMENT,
    username       VARCHAR(50)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('MAHASISWA','ADMIN_PRODI') NOT NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NULL     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mahasiswa (
    id_user        INT          NOT NULL,
    nim            VARCHAR(15)  NOT NULL,
    nama_lengkap   VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL,
    no_telepon     VARCHAR(20)  NULL,
    angkatan       SMALLINT     NULL,
    kelas          VARCHAR(20)  NULL,
    ipk            DECIMAL(3,2) NULL,
    jumlah_sks     SMALLINT     NULL,
    PRIMARY KEY (id_user),
    UNIQUE KEY uq_mahasiswa_nim (nim),
    UNIQUE KEY uq_mahasiswa_email (email),
    CONSTRAINT fk_mahasiswa_users FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE,
    CONSTRAINT ck_mahasiswa_ipk CHECK (ipk IS NULL OR ipk BETWEEN 0 AND 4)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Master Data
-- ---------------------------------------------------------------------
CREATE TABLE peminatan (
    kode_peminatan VARCHAR(10)  NOT NULL,
    nama_peminatan VARCHAR(100) NOT NULL,
    PRIMARY KEY (kode_peminatan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE job_profile (
    id_job_profile   INT          NOT NULL AUTO_INCREMENT,
    kode_peminatan   VARCHAR(10)  NOT NULL,
    nama_job_profile VARCHAR(100) NOT NULL,
    deskripsi        TEXT         NULL,
    PRIMARY KEY (id_job_profile),
    UNIQUE KEY uq_job_profile_nama (kode_peminatan, nama_job_profile),
    CONSTRAINT fk_job_profile_peminatan FOREIGN KEY (kode_peminatan) REFERENCES peminatan (kode_peminatan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mata_kuliah (
    kode_mk        VARCHAR(15)  NOT NULL,
    kode_peminatan VARCHAR(10)  NOT NULL,
    nama_mk        VARCHAR(100) NOT NULL,
    sks            TINYINT      NULL,      -- NULL = belum dikonfirmasi
    semester       TINYINT      NULL,      -- NULL = belum dikonfirmasi
    PRIMARY KEY (kode_mk),
    CONSTRAINT fk_mata_kuliah_peminatan FOREIGN KEY (kode_peminatan) REFERENCES peminatan (kode_peminatan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kompetensi (
    kode_kompetensi VARCHAR(10)  NOT NULL,
    nama_kompetensi VARCHAR(150) NOT NULL,
    jenis           ENUM('HARD_SKILL','SOFT_SKILL') NOT NULL,
    PRIMARY KEY (kode_kompetensi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pemetaan mata kuliah -> kompetensi (dipakai untuk skor dari nilai MK)
CREATE TABLE pemetaan_kompetensi (
    kode_mk         VARCHAR(15)  NOT NULL,
    kode_kompetensi VARCHAR(10)  NOT NULL,
    bobot           DECIMAL(5,4) NOT NULL,
    PRIMARY KEY (kode_mk, kode_kompetensi),
    CONSTRAINT fk_pemetaan_mk FOREIGN KEY (kode_mk) REFERENCES mata_kuliah (kode_mk),
    CONSTRAINT fk_pemetaan_kompetensi FOREIGN KEY (kode_kompetensi) REFERENCES kompetensi (kode_kompetensi),
    CONSTRAINT ck_pemetaan_bobot CHECK (bobot > 0 AND bobot <= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- class KebutuhanKompetensi. w = F / ΣF per job role per jenis (HS/SS).
CREATE TABLE job_role_kompetensi (
    id_job_profile  INT          NOT NULL,
    kode_kompetensi VARCHAR(10)  NOT NULL,
    frekuensi       SMALLINT     NOT NULL,
    bobot           DECIMAL(5,4) NOT NULL,
    PRIMARY KEY (id_job_profile, kode_kompetensi),
    CONSTRAINT fk_jrk_job FOREIGN KEY (id_job_profile) REFERENCES job_profile (id_job_profile),
    CONSTRAINT fk_jrk_kompetensi FOREIGN KEY (kode_kompetensi) REFERENCES kompetensi (kode_kompetensi),
    CONSTRAINT ck_jrk_frekuensi CHECK (frekuensi > 0),
    CONSTRAINT ck_jrk_bobot CHECK (bobot > 0 AND bobot <= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Skor kegiatan per kompetensi:
--   Σskor_k = Σ per kategori min(Σ skor kegiatan kategori itu yang ditag k, batas_per_kompetensi)
--   N_k     = min(Σskor_k / 10, 1)
CREATE TABLE kategori_kegiatan (
    kode_kategori        VARCHAR(10)  NOT NULL,
    nama_kategori        VARCHAR(50)  NOT NULL,
    cakupan              VARCHAR(150) NULL,
    urutan               TINYINT      NOT NULL,
    skor_maks            TINYINT      NOT NULL,
    batas_per_kompetensi TINYINT      NOT NULL,
    PRIMARY KEY (kode_kategori),
    UNIQUE KEY uq_kategori_urutan (urutan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kategori_kegiatan_skor (
    kode_kategori VARCHAR(10)  NOT NULL,
    skor          TINYINT      NOT NULL,
    kriteria      VARCHAR(100) NOT NULL,
    PRIMARY KEY (kode_kategori, skor),
    CONSTRAINT fk_rubrik_kategori FOREIGN KEY (kode_kategori) REFERENCES kategori_kegiatan (kode_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE parameter_perhitungan (
    id_parameter     INT          NOT NULL AUTO_INCREMENT,
    beta             DECIMAL(3,2) NOT NULL,
    ambang_kelayakan DECIMAL(3,2) NOT NULL,
    is_active         TINYINT(1)   NOT NULL DEFAULT 0,   -- tepat satu baris aktif (dijaga aplikasi)
    keterangan       VARCHAR(255) NULL,
    PRIMARY KEY (id_parameter),
    CONSTRAINT ck_param_beta CHECK (beta BETWEEN 0 AND 1),
    CONSTRAINT ck_param_ambang CHECK (ambang_kelayakan BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Pengajuan Profil
-- ---------------------------------------------------------------------
CREATE TABLE pengajuan_profil (
    id_pengajuan       INT         NOT NULL AUTO_INCREMENT,
    id_user            INT         NOT NULL,
    nomor_pengajuan    SMALLINT    NOT NULL,   -- urutan per mahasiswa, tetap saat resubmit
    kode_peminatan     VARCHAR(10) NOT NULL,
    id_job_profile     INT         NOT NULL,
    tanggal_pengajuan  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status             ENUM('MENUNGGU_VERIFIKASI','TERVERIFIKASI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU_VERIFIKASI',
    catatan_prodi      TEXT        NULL,
    tanggal_verifikasi DATETIME    NULL,
    PRIMARY KEY (id_pengajuan),
    UNIQUE KEY uq_pengajuan_nomor (id_user, nomor_pengajuan),
    CONSTRAINT fk_pengajuan_mahasiswa FOREIGN KEY (id_user) REFERENCES mahasiswa (id_user),
    CONSTRAINT fk_pengajuan_peminatan FOREIGN KEY (kode_peminatan) REFERENCES peminatan (kode_peminatan),
    CONSTRAINT fk_pengajuan_job FOREIGN KEY (id_job_profile) REFERENCES job_profile (id_job_profile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE nilai_mata_kuliah (
    id_pengajuan  INT         NOT NULL,
    kode_mk       VARCHAR(15) NOT NULL,
    nilai_angka   TINYINT     NULL,
    indeks        VARCHAR(2)  NULL,
    sudah_diambil TINYINT(1)  NOT NULL DEFAULT 1,
    PRIMARY KEY (id_pengajuan, kode_mk),
    CONSTRAINT fk_nilai_pengajuan FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_profil (id_pengajuan) ON DELETE CASCADE,
    CONSTRAINT fk_nilai_mk FOREIGN KEY (kode_mk) REFERENCES mata_kuliah (kode_mk),
    CONSTRAINT ck_nilai_angka CHECK (nilai_angka IS NULL OR nilai_angka BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kegiatan_non_akademik (
    id_kegiatan     INT          NOT NULL AUTO_INCREMENT,
    id_pengajuan    INT          NOT NULL,
    kode_kategori   VARCHAR(10)  NOT NULL,
    skor            TINYINT      NOT NULL,   -- level rubrik yang dipilih
    nama_kegiatan   VARCHAR(100) NOT NULL,
    penyelenggara   VARCHAR(100) NULL,
    tanggal_mulai   DATE         NULL,
    tanggal_selesai DATE         NULL,
    PRIMARY KEY (id_kegiatan),
    CONSTRAINT fk_kegiatan_pengajuan FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_profil (id_pengajuan) ON DELETE CASCADE,
    CONSTRAINT fk_kegiatan_kategori FOREIGN KEY (kode_kategori) REFERENCES kategori_kegiatan (kode_kategori),
    CONSTRAINT fk_kegiatan_rubrik FOREIGN KEY (kode_kategori, skor) REFERENCES kategori_kegiatan_skor (kode_kategori, skor),
    CONSTRAINT ck_kegiatan_tanggal CHECK (tanggal_selesai IS NULL OR tanggal_mulai IS NULL OR tanggal_selesai >= tanggal_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tag kompetensi kegiatan: maks 3 HARD_SKILL + 3 SOFT_SKILL (dijaga aplikasi)
CREATE TABLE kegiatan_kompetensi (
    id_kegiatan     INT         NOT NULL,
    kode_kompetensi VARCHAR(10) NOT NULL,
    PRIMARY KEY (id_kegiatan, kode_kompetensi),
    CONSTRAINT fk_kk_kegiatan FOREIGN KEY (id_kegiatan) REFERENCES kegiatan_non_akademik (id_kegiatan) ON DELETE CASCADE,
    CONSTRAINT fk_kk_kompetensi FOREIGN KEY (kode_kompetensi) REFERENCES kompetensi (kode_kompetensi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- KHS: id_kegiatan NULL. BUKTI_KEGIATAN: id_kegiatan wajib, satu dokumen per kegiatan.
CREATE TABLE dokumen (
    id_dokumen     INT          NOT NULL AUTO_INCREMENT,
    id_pengajuan   INT          NOT NULL,
    id_kegiatan    INT          NULL,
    jenis_dokumen  ENUM('KHS','BUKTI_KEGIATAN') NOT NULL,
    nama_file      VARCHAR(255) NOT NULL,
    path_file      VARCHAR(255) NOT NULL,
    ukuran_file    DECIMAL(6,2) NOT NULL,   -- satuan: tetapkan (KB/MB) dan pakai konsisten
    tipe_file      VARCHAR(10)  NOT NULL,
    tanggal_unggah DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_dokumen),
    UNIQUE KEY uq_dokumen_kegiatan (id_kegiatan),
    CONSTRAINT fk_dokumen_pengajuan FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_profil (id_pengajuan) ON DELETE CASCADE,
    CONSTRAINT fk_dokumen_kegiatan FOREIGN KEY (id_kegiatan) REFERENCES kegiatan_non_akademik (id_kegiatan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Hasil Perhitungan
-- ---------------------------------------------------------------------
CREATE TABLE profil_talenta (
    id_profil    INT      NOT NULL AUTO_INCREMENT,
    id_pengajuan INT      NOT NULL,
    id_parameter INT      NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_profil),
    UNIQUE KEY uq_profil_pengajuan (id_pengajuan),   -- 0..1 profil per pengajuan
    CONSTRAINT fk_profil_pengajuan FOREIGN KEY (id_pengajuan) REFERENCES pengajuan_profil (id_pengajuan) ON DELETE CASCADE,
    CONSTRAINT fk_profil_parameter FOREIGN KEY (id_parameter) REFERENCES parameter_perhitungan (id_parameter)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE skor_kompetensi (
    id_profil       INT          NOT NULL,
    kode_kompetensi VARCHAR(10)  NOT NULL,
    skor            DECIMAL(4,3) NOT NULL,
    PRIMARY KEY (id_profil, kode_kompetensi),
    CONSTRAINT fk_skor_profil FOREIGN KEY (id_profil) REFERENCES profil_talenta (id_profil) ON DELETE CASCADE,
    CONSTRAINT fk_skor_kompetensi FOREIGN KEY (kode_kompetensi) REFERENCES kompetensi (kode_kompetensi),
    CONSTRAINT ck_skor_range CHECK (skor BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE hasil_kecocokan (
    id_profil            INT          NOT NULL,
    id_job_profile       INT          NOT NULL,
    nilai_hard           DECIMAL(4,3) NOT NULL,
    nilai_soft           DECIMAL(4,3) NOT NULL,
    nilai_preferensi     DECIMAL(4,3) NOT NULL,
    peringkat            TINYINT      NOT NULL,
    kompetensi_terpenuhi TINYINT      NOT NULL,
    total_kompetensi     TINYINT      NOT NULL,
    PRIMARY KEY (id_profil, id_job_profile),
    UNIQUE KEY uq_hasil_peringkat (id_profil, peringkat),
    CONSTRAINT fk_hasil_profil FOREIGN KEY (id_profil) REFERENCES profil_talenta (id_profil) ON DELETE CASCADE,
    CONSTRAINT fk_hasil_job FOREIGN KEY (id_job_profile) REFERENCES job_profile (id_job_profile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
