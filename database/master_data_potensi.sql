-- =====================================================================
-- Master Data PotenSI — MySQL 8 / MariaDB 10.6+
-- Jalankan SETELAH schema_potensi.sql. Mengikuti docs/diagrams/erd.mmd.
-- Sumber angka: "Master Data PotenSI — Kompetensi & Bobot Job Role Seluruh
-- Peminatan" (29 Nov 2026).
--
-- job_role_kompetensi.bobot = F / ΣF (per job role, terpisah HS & SS),
-- dibulatkan 4 desimal (DECIMAL(5,4)). Untuk perhitungan, hitung ulang dari
-- frekuensi supaya Σw tepat 1.
-- =====================================================================

SET NAMES utf8mb4;
USE potensi;
START TRANSACTION;

-- Kosongkan master data dulu (urutan mengikuti foreign key).
DELETE FROM kategori_kegiatan_skor;
DELETE FROM kategori_kegiatan;
DELETE FROM job_role_kompetensi;
DELETE FROM pemetaan_kompetensi;
DELETE FROM kompetensi;
DELETE FROM mata_kuliah;
DELETE FROM job_profile;
DELETE FROM peminatan;
DELETE FROM parameter_perhitungan;

-- ---------------------------------------------------------------------
-- Peminatan
-- Sumber: Data_MK_dan_Peminatan.xlsx (ejaan "Intelligentce" dan "Resouce"
-- dibetulkan menjadi Intelligent dan Resource).
-- ---------------------------------------------------------------------
INSERT INTO peminatan (kode_peminatan, nama_peminatan) VALUES
    ('EISD', 'Enterprise Intelligent System Development'),
    ('EDM', 'Enterprise Data Management'),
    ('SAG', 'System Architecture and Governance'),
    ('EIM', 'Enterprise Infrastructure Management'),
    ('ERP', 'Enterprise Resource Planning');

-- ---------------------------------------------------------------------
-- Job profile (id 1–15, urutan sesuai dokumen)
-- ---------------------------------------------------------------------
INSERT INTO job_profile (id_job_profile, kode_peminatan, nama_job_profile, deskripsi) VALUES
    (1, 'EISD', 'Software Engineer', NULL),
    (2, 'EISD', 'IT Project Manager / Technical Program Manager', NULL),
    (3, 'EISD', 'Product Designer', NULL),
    (4, 'EDM', 'Data Analyst', NULL),
    (5, 'EDM', 'Data Architect', NULL),
    (6, 'EDM', 'Data Engineer', NULL),
    (7, 'SAG', 'IT Governance', NULL),
    (8, 'SAG', 'Enterprise Architect', NULL),
    (9, 'SAG', 'IT Auditor', NULL),
    (10, 'EIM', 'Network Engineer', NULL),
    (11, 'EIM', 'Cybersecurity Engineer', NULL),
    (12, 'EIM', 'Cloud Computing Engineer', NULL),
    (13, 'ERP', 'Functional Consultant', NULL),
    (14, 'ERP', 'Technical Consultant', NULL),
    (15, 'ERP', 'SCM/Logistic Officer', NULL);

-- ---------------------------------------------------------------------
-- Mata kuliah praktikum per peminatan
-- Sumber: Data_MK_dan_Peminatan.xlsx (diagram MK praktikum per peminatan +
-- tabel Kurikulum 2024 MK Wajib). kode_mk, nama_mk, sks, semester persis
-- dari Kurikulum 2024. Komentar = singkatan yang dipakai di diagram.
-- ---------------------------------------------------------------------
INSERT INTO mata_kuliah (kode_mk, kode_peminatan, nama_mk, sks, semester) VALUES
    ('BBK2AAB3', 'EISD', 'Analisis dan Perancangan Sistem Informasi', 3, 3),  -- APSI
    ('BBK1JAB3', 'EISD', 'Pemrograman Berorientasi Objek', 3, 2),  -- PBO
    ('BBK2DAB3', 'EISD', 'Pengembangan Aplikasi Website', 3, 3),  -- WAD
    ('BBK3EAB3', 'EISD', 'Proyek Perangkat Lunak', 3, 5),  -- PPL
    ('BBK1AAB4', 'EDM', 'Algoritma dan Pemrograman', 4, 1),  -- ALPRO
    ('BBK1LAB3', 'EDM', 'Sistem Basis Data', 3, 2),  -- BASDAT
    ('BBK2LAB3', 'EDM', 'Penambangan Data', 3, 4),  -- Data Mining
    ('BBK3BAB3', 'EDM', 'Data Warehouse dan Business Intelligence', 3, 5),  -- DWBI
    ('BBK1DAB3', 'SAG', 'Pengantar Sistem Informasi', 3, 1),  -- PSI
    ('BBK2CAB3', 'SAG', 'Pemodelan Proses Bisnis', 3, 3),  -- PPB
    ('BBK2NAB3', 'SAG', 'Rekayasa Proses Bisnis', 3, 4),  -- RPB
    ('BBK3IAB3', 'SAG', 'Tata Kelola dan Manajemen Teknologi Informasi', 3, 6),  -- Tatkel
    ('BBK3AAB3', 'SAG', 'Arsitektur Enterprise', 3, 5),  -- EA
    ('BBK1GAB3', 'EIM', 'Jaringan Komputer', 3, 2),  -- Jarkom
    ('BBK2FAB3', 'EIM', 'Sistem Operasi', 3, 3),  -- SO
    ('BBK2IAB3', 'EIM', 'Keamanan Sistem Informasi', 3, 4),  -- KSI
    ('BBK1EAB3', 'ERP', 'Sistem Enterprise', 3, 1),  -- SE
    ('BBK1IAB3', 'ERP', 'Manajemen Rantai Pasok', 3, 2),  -- SCM
    ('BBK2KAB3', 'ERP', 'Manajemen Sumber Daya Manusia', 3, 4),  -- HR
    ('BBK3FAB3', 'ERP', 'Sistem Informasi Akuntansi', 3, 5);  -- Accounting

-- ---------------------------------------------------------------------
-- Kompetensi: 38 HARD_SKILL + 13 SOFT_SKILL (12 WEF + SS-X-KOM lokal)
-- ---------------------------------------------------------------------
INSERT INTO kompetensi (kode_kompetensi, nama_kompetensi, jenis) VALUES
    ('HS-PRG', 'Pemrograman & Scripting', 'HARD_SKILL'),
    ('HS-WEB', 'Pengembangan Web & API', 'HARD_SKILL'),
    ('HS-ALG', 'Algoritma & Struktur Data', 'HARD_SKILL'),
    ('HS-SDS', 'Desain Perangkat Lunak (OOP, design patterns)', 'HARD_SKILL'),
    ('HS-DB', 'Basis Data & SQL', 'HARD_SKILL'),
    ('HS-CLD', 'Cloud & Sistem Terdistribusi', 'HARD_SKILL'),
    ('HS-SDLC', 'SDLC, CI/CD & Version Control', 'HARD_SKILL'),
    ('HS-TST', 'Testing & Debugging', 'HARD_SKILL'),
    ('HS-DAT', 'Analisis Data', 'HARD_SKILL'),
    ('HS-VIS', 'Visualisasi Data & Business Intelligence', 'HARD_SKILL'),
    ('HS-STAT', 'Statistik & Eksperimen (A/B test)', 'HARD_SKILL'),
    ('HS-DMOD', 'Pemodelan Data & Data Warehouse', 'HARD_SKILL'),
    ('HS-ETL', 'Pipeline Data & ETL', 'HARD_SKILL'),
    ('HS-BIG', 'Big Data & Streaming (Hadoop, Spark, Kafka)', 'HARD_SKILL'),
    ('HS-ARC', 'Arsitektur Solusi & Data', 'HARD_SKILL'),
    ('HS-INF', 'Infrastruktur TI (jaringan, storage, OS)', 'HARD_SKILL'),
    ('HS-AI', 'AI/ML & AI Tools', 'HARD_SKILL'),
    ('HS-PM', 'Manajemen Proyek/Program', 'HARD_SKILL'),
    ('HS-REQ', 'Analisis Kebutuhan & Requirement', 'HARD_SKILL'),
    ('HS-PRC', 'Perbaikan & Otomasi Proses Bisnis', 'HARD_SKILL'),
    ('HS-DOC', 'Dokumentasi Teknis', 'HARD_SKILL'),
    ('HS-UXD', 'Desain UX/Interaksi (termasuk design thinking)', 'HARD_SKILL'),
    ('HS-PRT', 'Prototyping & Design Tools', 'HARD_SKILL'),
    ('HS-NET', 'Jaringan komputer (routing, switching, TCP/IP, WAN, wireless)', 'HARD_SKILL'),
    ('HS-SEC', 'Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening)', 'HARD_SKILL'),
    ('HS-IR', 'Deteksi, respons insiden & forensik (SIEM, analisis ancaman)', 'HARD_SKILL'),
    ('HS-OPS', 'Operasi TI, monitoring & troubleshooting', 'HARD_SKILL'),
    ('HS-IAC', 'Infrastructure as Code & otomasi infrastruktur', 'HARD_SKILL'),
    ('HS-GOV', 'Tata kelola TI (COBIT, ITIL, kebijakan & standar TI)', 'HARD_SKILL'),
    ('HS-RSK', 'Manajemen risiko & kontrol TI', 'HARD_SKILL'),
    ('HS-CMP', 'Kepatuhan regulasi & standar', 'HARD_SKILL'),
    ('HS-AUD', 'Audit TI & pengujian kontrol', 'HARD_SKILL'),
    ('HS-EA', 'Arsitektur enterprise & strategi TI (TOGAF, roadmap)', 'HARD_SKILL'),
    ('HS-ERP', 'Sistem enterprise: implementasi & konfigurasi ERP/CRM/WMS', 'HARD_SKILL'),
    ('HS-INT', 'Integrasi sistem, API & migrasi data', 'HARD_SKILL'),
    ('HS-ACC', 'Proses akuntansi & keuangan', 'HARD_SKILL'),
    ('HS-SCM', 'Logistik, gudang & supply chain', 'HARD_SKILL'),
    ('HS-SUP', 'Pelatihan & dukungan pengguna', 'HARD_SKILL'),
    ('SS-ANL', 'Analytical thinking', 'SOFT_SKILL'),
    ('SS-CRE', 'Creative thinking', 'SOFT_SKILL'),
    ('SS-RFA', 'Resilience, flexibility and agility', 'SOFT_SKILL'),
    ('SS-CLL', 'Curiosity and lifelong learning', 'SOFT_SKILL'),
    ('SS-DAD', 'Dependability and attention to detail', 'SOFT_SKILL'),
    ('SS-LSI', 'Leadership and social influence', 'SOFT_SKILL'),
    ('SS-EAL', 'Empathy and active listening', 'SOFT_SKILL'),
    ('SS-SYS', 'Systems thinking', 'SOFT_SKILL'),
    ('SS-MSA', 'Motivation and self-awareness', 'SOFT_SKILL'),
    ('SS-TCH', 'Teaching and mentoring', 'SOFT_SKILL'),
    ('SS-SVC', 'Service orientation and customer service', 'SOFT_SKILL'),
    ('SS-RMO', 'Resource management and operations', 'SOFT_SKILL'),
    ('SS-X-KOM', 'Komunikasi', 'SOFT_SKILL');

-- ---------------------------------------------------------------------
-- Kebutuhan kompetensi per job role (frekuensi F, bobot w = F/ΣF)
-- ---------------------------------------------------------------------
-- 1 · EISD · Software Engineer  (ΣF HS = 33, ΣF SS = 18)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (1, 'HS-AI', 3, 0.0909),
    (1, 'HS-DB', 4, 0.1212),
    (1, 'HS-PRG', 8, 0.2424),
    (1, 'HS-SDLC', 3, 0.0909),
    (1, 'HS-CLD', 4, 0.1212),
    (1, 'HS-SDS', 4, 0.1212),
    (1, 'HS-WEB', 4, 0.1212),
    (1, 'HS-ALG', 2, 0.0606),
    (1, 'HS-TST', 1, 0.0303),
    (1, 'SS-EAL', 3, 0.1667),
    (1, 'SS-X-KOM', 1, 0.0556),
    (1, 'SS-ANL', 2, 0.1111),
    (1, 'SS-LSI', 2, 0.1111),
    (1, 'SS-RFA', 3, 0.1667),
    (1, 'SS-DAD', 2, 0.1111),
    (1, 'SS-CLL', 3, 0.1667),
    (1, 'SS-CRE', 2, 0.1111);

-- 2 · EISD · IT Project Manager / Technical Program Manager  (ΣF HS = 15, ΣF SS = 14)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (2, 'HS-PM', 6, 0.4000),
    (2, 'HS-AI', 2, 0.1333),
    (2, 'HS-PRC', 3, 0.2000),
    (2, 'HS-SDLC', 1, 0.0667),
    (2, 'HS-DOC', 2, 0.1333),
    (2, 'HS-DAT', 1, 0.0667),
    (2, 'SS-EAL', 4, 0.2857),
    (2, 'SS-X-KOM', 4, 0.2857),
    (2, 'SS-ANL', 2, 0.1429),
    (2, 'SS-LSI', 3, 0.2143),
    (2, 'SS-DAD', 1, 0.0714);

-- 3 · EISD · Product Designer  (ΣF HS = 14, ΣF SS = 19)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (3, 'HS-UXD', 6, 0.4286),
    (3, 'HS-AI', 2, 0.1429),
    (3, 'HS-PRT', 4, 0.2857),
    (3, 'HS-DB', 2, 0.1429),
    (3, 'SS-EAL', 5, 0.2632),
    (3, 'SS-X-KOM', 2, 0.1053),
    (3, 'SS-ANL', 3, 0.1579),
    (3, 'SS-LSI', 1, 0.0526),
    (3, 'SS-RFA', 3, 0.1579),
    (3, 'SS-DAD', 2, 0.1053),
    (3, 'SS-CLL', 2, 0.1053),
    (3, 'SS-CRE', 1, 0.0526);

-- 4 · EDM · Data Analyst  (ΣF HS = 25, ΣF SS = 18)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (4, 'HS-DAT', 6, 0.2400),
    (4, 'HS-AI', 2, 0.0800),
    (4, 'HS-DB', 4, 0.1600),
    (4, 'HS-VIS', 4, 0.1600),
    (4, 'HS-DMOD', 1, 0.0400),
    (4, 'HS-STAT', 2, 0.0800),
    (4, 'HS-BIG', 1, 0.0400),
    (4, 'HS-PM', 2, 0.0800),
    (4, 'HS-REQ', 2, 0.0800),
    (4, 'HS-PRC', 1, 0.0400),
    (4, 'SS-EAL', 4, 0.2222),
    (4, 'SS-X-KOM', 4, 0.2222),
    (4, 'SS-ANL', 4, 0.2222),
    (4, 'SS-DAD', 2, 0.1111),
    (4, 'SS-CLL', 2, 0.1111),
    (4, 'SS-LSI', 1, 0.0556),
    (4, 'SS-CRE', 1, 0.0556);

-- 5 · EDM · Data Architect  (ΣF HS = 24, ΣF SS = 15)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (5, 'HS-PRG', 4, 0.1667),
    (5, 'HS-DAT', 1, 0.0417),
    (5, 'HS-AI', 4, 0.1667),
    (5, 'HS-CLD', 5, 0.2083),
    (5, 'HS-ETL', 2, 0.0833),
    (5, 'HS-VIS', 1, 0.0417),
    (5, 'HS-DMOD', 1, 0.0417),
    (5, 'HS-STAT', 1, 0.0417),
    (5, 'HS-ARC', 3, 0.1250),
    (5, 'HS-INF', 2, 0.0833),
    (5, 'SS-EAL', 4, 0.2667),
    (5, 'SS-X-KOM', 4, 0.2667),
    (5, 'SS-ANL', 1, 0.0667),
    (5, 'SS-DAD', 2, 0.1333),
    (5, 'SS-CLL', 2, 0.1333),
    (5, 'SS-LSI', 2, 0.1333);

-- 6 · EDM · Data Engineer  (ΣF HS = 32, ΣF SS = 18)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (6, 'HS-PRG', 6, 0.1875),
    (6, 'HS-DAT', 2, 0.0625),
    (6, 'HS-AI', 3, 0.0938),
    (6, 'HS-CLD', 2, 0.0625),
    (6, 'HS-DB', 3, 0.0938),
    (6, 'HS-ETL', 5, 0.1563),
    (6, 'HS-VIS', 1, 0.0313),
    (6, 'HS-DMOD', 4, 0.1250),
    (6, 'HS-STAT', 2, 0.0625),
    (6, 'HS-BIG', 3, 0.0938),
    (6, 'HS-SDLC', 1, 0.0313),
    (6, 'SS-EAL', 4, 0.2222),
    (6, 'SS-X-KOM', 2, 0.1111),
    (6, 'SS-ANL', 3, 0.1667),
    (6, 'SS-DAD', 3, 0.1667),
    (6, 'SS-CLL', 2, 0.1111),
    (6, 'SS-CRE', 2, 0.1111),
    (6, 'SS-RFA', 2, 0.1111);

-- 7 · SAG · IT Governance  (ΣF HS = 29, ΣF SS = 21)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (7, 'HS-RSK', 6, 0.2069),
    (7, 'HS-CMP', 6, 0.2069),
    (7, 'HS-AUD', 6, 0.2069),
    (7, 'HS-GOV', 6, 0.2069),
    (7, 'HS-DOC', 2, 0.0690),
    (7, 'HS-PM', 2, 0.0690),
    (7, 'HS-SEC', 1, 0.0345),
    (7, 'SS-LSI', 3, 0.1429),
    (7, 'SS-X-KOM', 3, 0.1429),
    (7, 'SS-EAL', 3, 0.1429),
    (7, 'SS-ANL', 2, 0.0952),
    (7, 'SS-CLL', 2, 0.0952),
    (7, 'SS-TCH', 2, 0.0952),
    (7, 'SS-MSA', 1, 0.0476),
    (7, 'SS-DAD', 2, 0.0952),
    (7, 'SS-RFA', 1, 0.0476),
    (7, 'SS-RMO', 1, 0.0476),
    (7, 'SS-CRE', 1, 0.0476);

-- 8 · SAG · Enterprise Architect  (ΣF HS = 44, ΣF SS = 21)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (8, 'HS-RSK', 2, 0.0455),
    (8, 'HS-CMP', 4, 0.0909),
    (8, 'HS-GOV', 2, 0.0455),
    (8, 'HS-DOC', 2, 0.0455),
    (8, 'HS-PM', 5, 0.1136),
    (8, 'HS-ARC', 6, 0.1364),
    (8, 'HS-EA', 6, 0.1364),
    (8, 'HS-SEC', 2, 0.0455),
    (8, 'HS-ERP', 2, 0.0455),
    (8, 'HS-CLD', 3, 0.0682),
    (8, 'HS-AI', 2, 0.0455),
    (8, 'HS-INT', 2, 0.0455),
    (8, 'HS-REQ', 2, 0.0455),
    (8, 'HS-SDLC', 2, 0.0455),
    (8, 'HS-TST', 2, 0.0455),
    (8, 'SS-LSI', 3, 0.1429),
    (8, 'SS-X-KOM', 3, 0.1429),
    (8, 'SS-EAL', 3, 0.1429),
    (8, 'SS-ANL', 3, 0.1429),
    (8, 'SS-CLL', 2, 0.0952),
    (8, 'SS-MSA', 2, 0.0952),
    (8, 'SS-RFA', 1, 0.0476),
    (8, 'SS-SYS', 1, 0.0476),
    (8, 'SS-RMO', 1, 0.0476),
    (8, 'SS-SVC', 2, 0.0952);

-- 9 · SAG · IT Auditor  (ΣF HS = 35, ΣF SS = 16)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (9, 'HS-RSK', 6, 0.1714),
    (9, 'HS-CMP', 4, 0.1143),
    (9, 'HS-AUD', 6, 0.1714),
    (9, 'HS-GOV', 3, 0.0857),
    (9, 'HS-DOC', 6, 0.1714),
    (9, 'HS-PM', 2, 0.0571),
    (9, 'HS-SEC', 1, 0.0286),
    (9, 'HS-ERP', 2, 0.0571),
    (9, 'HS-CLD', 1, 0.0286),
    (9, 'HS-ACC', 2, 0.0571),
    (9, 'HS-DAT', 1, 0.0286),
    (9, 'HS-DB', 1, 0.0286),
    (9, 'SS-LSI', 3, 0.1875),
    (9, 'SS-X-KOM', 3, 0.1875),
    (9, 'SS-EAL', 2, 0.1250),
    (9, 'SS-ANL', 1, 0.0625),
    (9, 'SS-CLL', 1, 0.0625),
    (9, 'SS-TCH', 2, 0.1250),
    (9, 'SS-MSA', 1, 0.0625),
    (9, 'SS-DAD', 1, 0.0625),
    (9, 'SS-RFA', 1, 0.0625),
    (9, 'SS-SYS', 1, 0.0625);

-- 10 · EIM · Network Engineer  (ΣF HS = 36, ΣF SS = 19)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (10, 'HS-PRG', 3, 0.0833),
    (10, 'HS-SEC', 4, 0.1111),
    (10, 'HS-INF', 4, 0.1111),
    (10, 'HS-CLD', 4, 0.1111),
    (10, 'HS-OPS', 6, 0.1667),
    (10, 'HS-NET', 6, 0.1667),
    (10, 'HS-SDLC', 4, 0.1111),
    (10, 'HS-IAC', 4, 0.1111),
    (10, 'HS-AI', 1, 0.0278),
    (10, 'SS-LSI', 3, 0.1579),
    (10, 'SS-EAL', 2, 0.1053),
    (10, 'SS-ANL', 2, 0.1053),
    (10, 'SS-TCH', 1, 0.0526),
    (10, 'SS-X-KOM', 3, 0.1579),
    (10, 'SS-SVC', 1, 0.0526),
    (10, 'SS-CLL', 1, 0.0526),
    (10, 'SS-RFA', 1, 0.0526),
    (10, 'SS-DAD', 1, 0.0526),
    (10, 'SS-MSA', 2, 0.1053),
    (10, 'SS-RMO', 1, 0.0526),
    (10, 'SS-SYS', 1, 0.0526);

-- 11 · EIM · Cybersecurity Engineer  (ΣF HS = 33, ΣF SS = 19)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (11, 'HS-PRG', 6, 0.1818),
    (11, 'HS-SEC', 6, 0.1818),
    (11, 'HS-INF', 4, 0.1212),
    (11, 'HS-CLD', 3, 0.0909),
    (11, 'HS-NET', 2, 0.0606),
    (11, 'HS-SDLC', 2, 0.0606),
    (11, 'HS-DOC', 2, 0.0606),
    (11, 'HS-IR', 4, 0.1212),
    (11, 'HS-RSK', 2, 0.0606),
    (11, 'HS-WEB', 2, 0.0606),
    (11, 'SS-LSI', 3, 0.1579),
    (11, 'SS-EAL', 3, 0.1579),
    (11, 'SS-ANL', 3, 0.1579),
    (11, 'SS-TCH', 2, 0.1053),
    (11, 'SS-X-KOM', 3, 0.1579),
    (11, 'SS-SVC', 1, 0.0526),
    (11, 'SS-CLL', 2, 0.1053),
    (11, 'SS-RFA', 2, 0.1053);

-- 12 · EIM · Cloud Computing Engineer  (ΣF HS = 50, ΣF SS = 12)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (12, 'HS-PRG', 6, 0.1200),
    (12, 'HS-SEC', 2, 0.0400),
    (12, 'HS-INF', 5, 0.1000),
    (12, 'HS-CLD', 6, 0.1200),
    (12, 'HS-OPS', 6, 0.1200),
    (12, 'HS-NET', 2, 0.0400),
    (12, 'HS-SDLC', 2, 0.0400),
    (12, 'HS-IAC', 2, 0.0400),
    (12, 'HS-DOC', 4, 0.0800),
    (12, 'HS-SUP', 4, 0.0800),
    (12, 'HS-AI', 1, 0.0200),
    (12, 'HS-ARC', 2, 0.0400),
    (12, 'HS-BIG', 2, 0.0400),
    (12, 'HS-DB', 2, 0.0400),
    (12, 'HS-ETL', 2, 0.0400),
    (12, 'HS-INT', 2, 0.0400),
    (12, 'SS-LSI', 2, 0.1667),
    (12, 'SS-EAL', 2, 0.1667),
    (12, 'SS-ANL', 1, 0.0833),
    (12, 'SS-TCH', 2, 0.1667),
    (12, 'SS-SVC', 2, 0.1667),
    (12, 'SS-CLL', 1, 0.0833),
    (12, 'SS-RFA', 1, 0.0833),
    (12, 'SS-DAD', 1, 0.0833);

-- 13 · ERP · Functional Consultant  (ΣF HS = 41, ΣF SS = 23)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (13, 'HS-SCM', 2, 0.0488),
    (13, 'HS-ERP', 6, 0.1463),
    (13, 'HS-PRC', 6, 0.1463),
    (13, 'HS-DOC', 6, 0.1463),
    (13, 'HS-REQ', 6, 0.1463),
    (13, 'HS-OPS', 2, 0.0488),
    (13, 'HS-TST', 2, 0.0488),
    (13, 'HS-SUP', 4, 0.0976),
    (13, 'HS-ACC', 3, 0.0732),
    (13, 'HS-PM', 3, 0.0732),
    (13, 'HS-INF', 1, 0.0244),
    (13, 'SS-DAD', 3, 0.1304),
    (13, 'SS-EAL', 3, 0.1304),
    (13, 'SS-X-KOM', 3, 0.1304),
    (13, 'SS-ANL', 3, 0.1304),
    (13, 'SS-RFA', 3, 0.1304),
    (13, 'SS-SVC', 3, 0.1304),
    (13, 'SS-CRE', 1, 0.0435),
    (13, 'SS-CLL', 1, 0.0435),
    (13, 'SS-MSA', 2, 0.0870),
    (13, 'SS-LSI', 1, 0.0435);

-- 14 · ERP · Technical Consultant  (ΣF HS = 58, ΣF SS = 24)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (14, 'HS-ERP', 6, 0.1034),
    (14, 'HS-PRC', 2, 0.0345),
    (14, 'HS-DOC', 6, 0.1034),
    (14, 'HS-REQ', 6, 0.1034),
    (14, 'HS-OPS', 6, 0.1034),
    (14, 'HS-TST', 6, 0.1034),
    (14, 'HS-SUP', 2, 0.0345),
    (14, 'HS-INT', 6, 0.1034),
    (14, 'HS-PRG', 6, 0.1034),
    (14, 'HS-WEB', 5, 0.0862),
    (14, 'HS-CLD', 4, 0.0690),
    (14, 'HS-AI', 2, 0.0345),
    (14, 'HS-DB', 1, 0.0172),
    (14, 'SS-DAD', 3, 0.1250),
    (14, 'SS-EAL', 3, 0.1250),
    (14, 'SS-X-KOM', 3, 0.1250),
    (14, 'SS-ANL', 3, 0.1250),
    (14, 'SS-RFA', 3, 0.1250),
    (14, 'SS-SVC', 2, 0.0833),
    (14, 'SS-CRE', 2, 0.0833),
    (14, 'SS-CLL', 3, 0.1250),
    (14, 'SS-MSA', 2, 0.0833);

-- 15 · ERP · SCM/Logistic Officer  (ΣF HS = 15, ΣF SS = 19)
INSERT INTO job_role_kompetensi (id_job_profile, kode_kompetensi, frekuensi, bobot) VALUES
    (15, 'HS-SCM', 6, 0.4000),
    (15, 'HS-ERP', 2, 0.1333),
    (15, 'HS-PRC', 3, 0.2000),
    (15, 'HS-DAT', 4, 0.2667),
    (15, 'SS-DAD', 3, 0.1579),
    (15, 'SS-EAL', 3, 0.1579),
    (15, 'SS-X-KOM', 3, 0.1579),
    (15, 'SS-ANL', 2, 0.1053),
    (15, 'SS-RFA', 2, 0.1053),
    (15, 'SS-SVC', 1, 0.0526),
    (15, 'SS-CRE', 2, 0.1053),
    (15, 'SS-CLL', 1, 0.0526),
    (15, 'SS-LSI', 1, 0.0526),
    (15, 'SS-RMO', 1, 0.0526);

-- ---------------------------------------------------------------------
-- Pemetaan mata kuliah -> kompetensi (119 baris, 20 MK)
-- bobot: hard skill utama 1.0, hard skill pendukung 0.5, soft skill 0.5.
-- ---------------------------------------------------------------------
INSERT INTO pemetaan_kompetensi (kode_mk, kode_kompetensi, bobot) VALUES
    ('BBK2AAB3', 'HS-REQ', 1.0000),  -- APSI: HS utama
    ('BBK2AAB3', 'HS-SDS', 1.0000),  -- APSI: HS utama
    ('BBK2AAB3', 'HS-SDLC', 0.5000),  -- APSI: HS pendukung
    ('BBK2AAB3', 'HS-DOC', 0.5000),  -- APSI: HS pendukung
    ('BBK2AAB3', 'SS-ANL', 0.5000),  -- APSI: soft skill
    ('BBK2AAB3', 'SS-SYS', 0.5000),  -- APSI: soft skill
    ('BBK2AAB3', 'SS-EAL', 0.5000),  -- APSI: soft skill
    ('BBK1JAB3', 'HS-PRG', 1.0000),  -- PBO: HS utama
    ('BBK1JAB3', 'HS-SDS', 1.0000),  -- PBO: HS utama
    ('BBK1JAB3', 'HS-ALG', 0.5000),  -- PBO: HS pendukung
    ('BBK1JAB3', 'HS-TST', 0.5000),  -- PBO: HS pendukung
    ('BBK1JAB3', 'SS-ANL', 0.5000),  -- PBO: soft skill
    ('BBK1JAB3', 'SS-DAD', 0.5000),  -- PBO: soft skill
    ('BBK2DAB3', 'HS-WEB', 1.0000),  -- WAD: HS utama
    ('BBK2DAB3', 'HS-PRG', 1.0000),  -- WAD: HS utama
    ('BBK2DAB3', 'HS-DB', 0.5000),  -- WAD: HS pendukung
    ('BBK2DAB3', 'HS-SDLC', 0.5000),  -- WAD: HS pendukung
    ('BBK2DAB3', 'SS-CRE', 0.5000),  -- WAD: soft skill
    ('BBK2DAB3', 'SS-DAD', 0.5000),  -- WAD: soft skill
    ('BBK2DAB3', 'SS-CLL', 0.5000),  -- WAD: soft skill
    ('BBK3EAB3', 'HS-PM', 1.0000),  -- PPL: HS utama
    ('BBK3EAB3', 'HS-SDLC', 1.0000),  -- PPL: HS utama
    ('BBK3EAB3', 'HS-REQ', 0.5000),  -- PPL: HS pendukung
    ('BBK3EAB3', 'HS-TST', 0.5000),  -- PPL: HS pendukung
    ('BBK3EAB3', 'HS-DOC', 0.5000),  -- PPL: HS pendukung
    ('BBK3EAB3', 'SS-LSI', 0.5000),  -- PPL: soft skill
    ('BBK3EAB3', 'SS-EAL', 0.5000),  -- PPL: soft skill
    ('BBK3EAB3', 'SS-X-KOM', 0.5000),  -- PPL: soft skill
    ('BBK1AAB4', 'HS-ALG', 1.0000),  -- ALPRO: HS utama
    ('BBK1AAB4', 'HS-PRG', 1.0000),  -- ALPRO: HS utama
    ('BBK1AAB4', 'SS-ANL', 0.5000),  -- ALPRO: soft skill
    ('BBK1AAB4', 'SS-DAD', 0.5000),  -- ALPRO: soft skill
    ('BBK1LAB3', 'HS-DB', 1.0000),  -- BASDAT: HS utama
    ('BBK1LAB3', 'HS-DMOD', 1.0000),  -- BASDAT: HS utama
    ('BBK1LAB3', 'SS-ANL', 0.5000),  -- BASDAT: soft skill
    ('BBK1LAB3', 'SS-DAD', 0.5000),  -- BASDAT: soft skill
    ('BBK2LAB3', 'HS-AI', 1.0000),  -- Data Mining: HS utama
    ('BBK2LAB3', 'HS-DAT', 1.0000),  -- Data Mining: HS utama
    ('BBK2LAB3', 'HS-STAT', 0.5000),  -- Data Mining: HS pendukung
    ('BBK2LAB3', 'HS-PRG', 0.5000),  -- Data Mining: HS pendukung
    ('BBK2LAB3', 'SS-ANL', 0.5000),  -- Data Mining: soft skill
    ('BBK2LAB3', 'SS-CLL', 0.5000),  -- Data Mining: soft skill
    ('BBK3BAB3', 'HS-DMOD', 1.0000),  -- DWBI: HS utama
    ('BBK3BAB3', 'HS-ETL', 1.0000),  -- DWBI: HS utama
    ('BBK3BAB3', 'HS-VIS', 1.0000),  -- DWBI: HS utama
    ('BBK3BAB3', 'HS-DB', 0.5000),  -- DWBI: HS pendukung
    ('BBK3BAB3', 'SS-ANL', 0.5000),  -- DWBI: soft skill
    ('BBK3BAB3', 'SS-SYS', 0.5000),  -- DWBI: soft skill
    ('BBK1DAB3', 'HS-PRC', 0.5000),  -- PSI: HS pendukung
    ('BBK1DAB3', 'HS-CMP', 0.5000),  -- PSI: HS pendukung
    ('BBK1DAB3', 'HS-AI', 0.5000),  -- PSI: HS pendukung
    ('BBK1DAB3', 'SS-SYS', 0.5000),  -- PSI: soft skill
    ('BBK1DAB3', 'SS-RFA', 0.5000),  -- PSI: soft skill
    ('BBK1DAB3', 'SS-CLL', 0.5000),  -- PSI: soft skill
    ('BBK2CAB3', 'HS-PRC', 1.0000),  -- PPB: HS utama
    ('BBK2CAB3', 'HS-REQ', 0.5000),  -- PPB: HS pendukung
    ('BBK2CAB3', 'HS-DOC', 0.5000),  -- PPB: HS pendukung
    ('BBK2CAB3', 'SS-SYS', 0.5000),  -- PPB: soft skill
    ('BBK2CAB3', 'SS-ANL', 0.5000),  -- PPB: soft skill
    ('BBK2NAB3', 'HS-PRC', 1.0000),  -- RPB: HS utama
    ('BBK2NAB3', 'HS-ERP', 0.5000),  -- RPB: HS pendukung
    ('BBK2NAB3', 'SS-SYS', 0.5000),  -- RPB: soft skill
    ('BBK2NAB3', 'SS-ANL', 0.5000),  -- RPB: soft skill
    ('BBK2NAB3', 'SS-CRE', 0.5000),  -- RPB: soft skill
    ('BBK3IAB3', 'HS-GOV', 1.0000),  -- Tatkel: HS utama
    ('BBK3IAB3', 'HS-RSK', 1.0000),  -- Tatkel: HS utama
    ('BBK3IAB3', 'HS-CMP', 0.5000),  -- Tatkel: HS pendukung
    ('BBK3IAB3', 'HS-AUD', 0.5000),  -- Tatkel: HS pendukung
    ('BBK3IAB3', 'SS-SYS', 0.5000),  -- Tatkel: soft skill
    ('BBK3IAB3', 'SS-ANL', 0.5000),  -- Tatkel: soft skill
    ('BBK3IAB3', 'SS-LSI', 0.5000),  -- Tatkel: soft skill
    ('BBK3AAB3', 'HS-EA', 1.0000),  -- EA: HS utama
    ('BBK3AAB3', 'HS-ARC', 1.0000),  -- EA: HS utama
    ('BBK3AAB3', 'HS-PRC', 0.5000),  -- EA: HS pendukung
    ('BBK3AAB3', 'HS-GOV', 0.5000),  -- EA: HS pendukung
    ('BBK3AAB3', 'SS-SYS', 0.5000),  -- EA: soft skill
    ('BBK3AAB3', 'SS-ANL', 0.5000),  -- EA: soft skill
    ('BBK1GAB3', 'HS-NET', 1.0000),  -- Jarkom: HS utama
    ('BBK1GAB3', 'HS-INF', 1.0000),  -- Jarkom: HS utama
    ('BBK1GAB3', 'HS-OPS', 0.5000),  -- Jarkom: HS pendukung
    ('BBK1GAB3', 'HS-SEC', 0.5000),  -- Jarkom: HS pendukung
    ('BBK1GAB3', 'SS-ANL', 0.5000),  -- Jarkom: soft skill
    ('BBK1GAB3', 'SS-DAD', 0.5000),  -- Jarkom: soft skill
    ('BBK2FAB3', 'HS-INF', 1.0000),  -- SO: HS utama
    ('BBK2FAB3', 'HS-OPS', 1.0000),  -- SO: HS utama
    ('BBK2FAB3', 'HS-PRG', 0.5000),  -- SO: HS pendukung
    ('BBK2FAB3', 'SS-ANL', 0.5000),  -- SO: soft skill
    ('BBK2FAB3', 'SS-DAD', 0.5000),  -- SO: soft skill
    ('BBK2IAB3', 'HS-SEC', 1.0000),  -- KSI: HS utama
    ('BBK2IAB3', 'HS-RSK', 1.0000),  -- KSI: HS utama
    ('BBK2IAB3', 'HS-IR', 0.5000),  -- KSI: HS pendukung
    ('BBK2IAB3', 'HS-NET', 0.5000),  -- KSI: HS pendukung
    ('BBK2IAB3', 'HS-CMP', 0.5000),  -- KSI: HS pendukung
    ('BBK2IAB3', 'SS-ANL', 0.5000),  -- KSI: soft skill
    ('BBK2IAB3', 'SS-DAD', 0.5000),  -- KSI: soft skill
    ('BBK2IAB3', 'SS-SYS', 0.5000),  -- KSI: soft skill
    ('BBK1EAB3', 'HS-ERP', 1.0000),  -- SE: HS utama
    ('BBK1EAB3', 'HS-PRC', 1.0000),  -- SE: HS utama
    ('BBK1EAB3', 'HS-INT', 0.5000),  -- SE: HS pendukung
    ('BBK1EAB3', 'HS-SCM', 0.5000),  -- SE: HS pendukung
    ('BBK1EAB3', 'HS-ACC', 0.5000),  -- SE: HS pendukung
    ('BBK1EAB3', 'SS-SYS', 0.5000),  -- SE: soft skill
    ('BBK1EAB3', 'SS-ANL', 0.5000),  -- SE: soft skill
    ('BBK1IAB3', 'HS-SCM', 1.0000),  -- SCM: HS utama
    ('BBK1IAB3', 'HS-ERP', 0.5000),  -- SCM: HS pendukung
    ('BBK1IAB3', 'HS-DAT', 0.5000),  -- SCM: HS pendukung
    ('BBK1IAB3', 'SS-SYS', 0.5000),  -- SCM: soft skill
    ('BBK1IAB3', 'SS-ANL', 0.5000),  -- SCM: soft skill
    ('BBK1IAB3', 'SS-RMO', 0.5000),  -- SCM: soft skill
    ('BBK2KAB3', 'HS-ERP', 0.5000),  -- HR: HS pendukung
    ('BBK2KAB3', 'HS-PRC', 0.5000),  -- HR: HS pendukung
    ('BBK2KAB3', 'SS-LSI', 0.5000),  -- HR: soft skill
    ('BBK2KAB3', 'SS-EAL', 0.5000),  -- HR: soft skill
    ('BBK2KAB3', 'SS-RMO', 0.5000),  -- HR: soft skill
    ('BBK3FAB3', 'HS-ACC', 1.0000),  -- Accounting: HS utama
    ('BBK3FAB3', 'HS-ERP', 1.0000),  -- Accounting: HS utama
    ('BBK3FAB3', 'HS-DAT', 0.5000),  -- Accounting: HS pendukung
    ('BBK3FAB3', 'SS-DAD', 0.5000),  -- Accounting: soft skill
    ('BBK3FAB3', 'SS-ANL', 0.5000);  -- Accounting: soft skill

-- ---------------------------------------------------------------------
-- Kategori kegiatan non-akademik dan rubrik skor
-- ---------------------------------------------------------------------
INSERT INTO kategori_kegiatan (kode_kategori, nama_kategori, cakupan, urutan, skor_maks, batas_per_kompetensi) VALUES
    ('MAGANG', 'Magang', 'Magang di perusahaan atau instansi', 1, 5, 10),
    ('SERTIFIKAT', 'Sertifikasi', 'Sertifikat kompetensi atau profesi (misalnya BNSP, SAP)', 2, 4, 8),
    ('LOMBA', 'Lomba', 'Kompetisi tingkat kampus, nasional, atau internasional', 3, 3, 6),
    ('PELATIHAN', 'Pelatihan/bootcamp', 'Pelatihan, workshop, dan bootcamp', 4, 2, 4),
    ('SEMINAR', 'Seminar/webinar', 'Seminar dan webinar', 5, 1, 2);

INSERT INTO kategori_kegiatan_skor (kode_kategori, skor, kriteria) VALUES
    ('MAGANG', 5, '≥ 3 bulan dan relevan'),
    ('MAGANG', 4, '< 3 bulan dan relevan'),
    ('SERTIFIKAT', 4, 'Profesional (misalnya AWS SAA, CISA, ISTQB CTFL)'),
    ('SERTIFIKAT', 3, 'Fundamental (misalnya AWS CCP)'),
    ('SERTIFIKAT', 2, 'Sertifikat course'),
    ('LOMBA', 3, 'Juara nasional/internasional'),
    ('LOMBA', 2, 'Juara regional atau finalis nasional'),
    ('LOMBA', 1, 'Peserta'),
    ('PELATIHAN', 2, '≥ 40 jam dengan proyek/ujian'),
    ('PELATIHAN', 1, '< 40 jam'),
    ('SEMINAR', 1, '1 per kegiatan');

-- ---------------------------------------------------------------------
-- Parameter perhitungan
--   beta 0,60  : porsi permintaan hard skill di 19 lowongan entry-level
--                EISD/EDM = 143/245 = 0,584 (median per job role 0,598);
--                sejalan dengan core:secondary 60:40 Profile Matching (Kusrini, 2007).
--   ambang 0,50: TalentWorks (2018), >6.000 lamaran di 118 industri —
--                memenuhi 50% syarat sama baiknya dengan 90% untuk peluang interview.
-- ---------------------------------------------------------------------
INSERT INTO parameter_perhitungan (id_parameter, beta, ambang_kelayakan, is_active, keterangan) VALUES
    (1, 0.60, 0.50, 1, 'Parameter berbasis data lowongan dan TalentWorks (2018)');

COMMIT;
