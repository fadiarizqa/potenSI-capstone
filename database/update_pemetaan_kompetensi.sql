-- =====================================================================
-- Tambahan master data PotenSI: pemetaan mata kuliah -> kompetensi
-- MySQL 8 / MariaDB 10.6+
--
-- Untuk database yang SUDAH berisi data. File ini hanya mengisi ulang tabel
-- pemetaan_kompetensi; tabel lain dan data transaksi tidak disentuh.
-- Aman dijalankan lebih dari sekali.
-- bobot: hard skill utama 1.0, hard skill pendukung 0.5, soft skill 0.5.
-- =====================================================================

SET NAMES utf8mb4;
USE potensi;
START TRANSACTION;

DELETE FROM pemetaan_kompetensi;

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

COMMIT;
