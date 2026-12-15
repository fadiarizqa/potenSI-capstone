# Dokumen Master Data PotenSI v1.3

Sistem Talent Management S1 Sistem Informasi · Telkom University · Fadia · 15 Desember 2026

Dokumen ini adalah **satu-satunya acuan master data**. Isinya menggabungkan Master Data v1.2, keputusan di Catatan Kekurangan v6, dan pengodean ulang EISD/EDM. Ketiga dokumen itu tidak perlu dibuka lagi untuk mengisi basis data. Versi yang bisa langsung dibaca kode ada di file pendamping **PotenSI_Seed_Master_Data_v1.3.json**.

## Daftar isi

1. Pendahuluan
2. Struktur master data dan sumber
3. Metodologi pengumpulan dan pengodean lowongan
4. Rumus perhitungan
5. Master peminatan, job role, dan mata kuliah
6. Master kode kompetensi
7. Pemetaan mata kuliah ke kompetensi
8. Bobot kompetensi per job role
9. Kategori kegiatan dan parameter perhitungan
10. Catatan data dan batasan tahap 1
- Lampiran A. Pengodean per lowongan
- Lampiran B. Sumber data
- Referensi dan riwayat revisi

---

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menetapkan master data yang dipakai PotenSI untuk menghitung kecocokan profil mahasiswa dengan job role di setiap peminatan. Dokumen ini menjadi acuan tunggal untuk tiga hal: mengisi tabel master di basis data, menguji perhitungan, dan menulis laporan capstone.

### 1.2 Ruang lingkup

- 5 peminatan S1 Sistem Informasi: EISD, EDM, SAG, EIM, dan ERP.
- 15 job role, 3 per peminatan.
- 20 mata kuliah wajib peminatan beserta pemetaannya ke kompetensi.
- 51 kode kompetensi: 38 hard skill (HS-) dan 13 soft skill (SS-).
- Bobot kompetensi per job role, diturunkan dari 45 lowongan kerja early career (3 per job role).
- Kategori kegiatan non-akademik dan parameter perhitungan (α, β, ambang kelayakan).

Dokumen ini tidak mengatur tampilan antarmuka, alur verifikasi pengajuan, atau id job role di front end.

### 1.3 Definisi istilah

| Istilah | Definisi |
| --- | --- |
| Peminatan | Kelompok keahlian di S1 Sistem Informasi yang menjadi induk job role |
| Job role | Profil pekerjaan target yang dicocokkan dengan profil mahasiswa |
| Kompetensi | Hard skill atau soft skill, dikodekan dengan prefix HS- atau SS- |
| Sifat | Tingkat kebutuhan kompetensi di satu lowongan: W (wajib) = 2, N (nilai tambah) = 1, T (soft skill tersirat) = 1 |
| Frekuensi (F) | Jumlah nilai sifat suatu kompetensi dari ketiga lowongan satu job role |
| Bobot (w) | F ÷ ΣF, dihitung terpisah untuk hard skill dan soft skill sehingga jumlahnya 1 per jenis |
| A_k, N_k, S_k | Skor akademik, skor kegiatan, dan skor gabungan mahasiswa untuk kompetensi k (0–1) |
| V | Nilai preferensi SAW, yaitu tingkat kecocokan mahasiswa dengan job role |
| α | Porsi akademik dalam S_k (0,6) |
| β | Porsi hard skill dalam V (0,6) |
| Ambang kelayakan | Batas minimal V agar mahasiswa layak untuk job role (0,5) |
| Early career | Lowongan untuk fresh graduate, graduate programme, atau level junior |
| WEF | Kerangka soft skill World Economic Forum, acuan kode SS- |

---

## 2. Struktur master data dan sumber

| No | Kelompok master data | Tabel basis data | Bagian |
| --- | --- | --- | --- |
| 1 | Peminatan, job role, mata kuliah | peminatan, job_profile/job_role, mata_kuliah | 5 |
| 2 | Kode kompetensi HS dan SS | kompetensi | 6 |
| 3 | Pemetaan MK ke kompetensi | pemetaan_kompetensi / mk_kompetensi | 7 |
| 4 | Frekuensi (F) dan bobot (w) per job role | job_role_kompetensi | 8 |
| 5 | Kategori kegiatan non-akademik | kategori_kegiatan | 9 |
| 6 | Parameter α, β, ambang kelayakan | parameter_perhitungan | 9 |

Ketentuan umum:
- Kode kompetensi menjadi kunci di setiap relasi kompetensi. Prefix HS- atau SS- menentukan jenisnya.
- Semua kriteria bersifat benefit: makin tinggi skor mahasiswa, makin tinggi nilai preferensinya.
- Bobot hard skill dan soft skill masing-masing berjumlah 1 per job role.
- Id peminatan, job role, dan kategori diberikan basis data/front end. Seed memakai kode teks sebagai kunci.

### 2.1 Sumber data per peminatan

| Peminatan | Sumber data lowongan | Dipakai langsung | Diverifikasi / dikode ulang | Pengganti | Jumlah |
| --- | --- | --- | --- | --- | --- |
| EISD | Data Lowongan & Perhitungan Bobot EISD dan EDM; responsibilities dibaca ulang Des 2026 | 9 | – | – | 9 |
| EDM | Data Lowongan & Perhitungan Bobot EISD dan EDM; responsibilities dibaca ulang Des 2026 | 9 | – | – | 9 |
| SAG | System Design Documentation 7 dan internet | 3 | 2 | 4 | 9 |
| EIM | System Design Documentation 6 dan internet | 5 | 2 | 2 | 9 |
| ERP | System Design Documentation 4 dan internet; seluruhnya menerima fresh graduate | 0 | 3 | 6 | 9 |
| Total | | 26 | 7 | 12 | 45 |

Setiap lowongan dicatat dengan link sumber dan tanggal pengambilan (Lampiran A). Lowongan yang sudah ditutup tetap sah dipakai, karena yang diambil adalah isi kompetensinya pada tanggal pengambilan. Lowongan dipakai sebagai acuan kompetensi di ranah profesional, bukan untuk dilamar.

---

## 3. Metodologi pengumpulan dan pengodean lowongan

### 3.1 Pengumpulan lowongan

1. Untuk setiap job role dipilih 3 lowongan kerja, diutamakan berlevel early career (fresh graduate, graduate programme, atau junior).
2. Lowongan diambil dari situs karier resmi perusahaan bila tersedia. Bila tidak, dipakai portal lowongan atau agregator yang menampilkan isi lowongan lengkap.
3. Tanggal pengambilan dan link sumber dicatat per lowongan di Lampiran A.
4. Lowongan yang isinya tidak cocok dengan judulnya, duplikat, atau bukan early career diganti dengan lowongan setara.

### 3.2 Aturan pengodean

1. Setiap poin lowongan dipetakan ke kode kompetensi master. Satu kode dihitung sekali per lowongan, dengan sifat terkuat.
2. Nilai sifat: W = 2, N = 1, T = 1.
3. Bila alat ditulis sebagai alternatif dalam satu kategori (misalnya "SIEM, vulnerability scanner, atau Wireshark"), hanya dihitung satu kode.
4. Bobot tidak dipangkas. Kompetensi yang muncul di 1 dari 3 lowongan tetap dihitung.

Hal berikut dicatat tetapi **tidak dihitung** sebagai kompetensi: gelar, IPK, lama pengalaman, sertifikasi, bahasa, portofolio, kesediaan bepergian atau shift, pengetahuan domain industri (misalnya perbankan atau perkeretaapian), minat terhadap suatu bidang, Microsoft Office sebagai alat produktivitas umum, dan keselamatan kerja (K3) operasional. Excel yang disebut khusus untuk analisis data (misalnya "Excel tingkat lanjut", pivot, atau formula analisis) tetap dihitung sebagai HS-DAT.

### 3.3 Penentuan sifat (berlaku sama untuk kelima peminatan)

| Bagian di lowongan | Sifat |
| --- | --- |
| Kualifikasi wajib (Basic / Minimum / Required Qualifications; Core Skills di form tim) | W |
| Responsibilities / deskripsi pekerjaan / "About the job" | Hard skill → W; soft skill → T |
| Preferred Qualifications / Nice to have / Tag keahlian | N |
| Soft skill di kualifikasi wajib | W (SAG/EIM/ERP: semua T, lihat B-5) |

Batas pengodean responsibilities:
1. Kalimat yang hanya menggambarkan sikap kerja, kolaborasi, atau komunikasi dikode sebagai soft skill (T). Contohnya berbagi pengetahuan, presentasi, atau menulis konten teknis untuk pelanggan.
2. Manajemen risiko dalam konteks proyek masuk HS-PM. HS-RSK untuk risiko dan kontrol TI.
3. "Arsitektur" untuk software engineer dikode HS-SDS. Untuk data architect, data engineer, dan peran SAG dikode HS-ARC.
4. Lowongan pool dengan beberapa jalur (NVIDIA) dikode per jalur.

### 3.4 Pemetaan istilah soft skill (SAG, EIM, ERP)

SAG dan EIM memakai baris WEF yang ditulis tim, ditambah SS-X-KOM bila komunikasi atau presentasi disebut. Untuk ERP dan lowongan pengganti, istilah soft skill dipetakan sebagai berikut.

| Istilah di lowongan | Kode |
| --- | --- |
| Analytical Thinking, Problem Solving, Decision Making | SS-ANL |
| Creativity & Innovation, Continuous Improvement, Initiative & Proactiveness | SS-CRE |
| Adaptability, Adaptability & Learning Agility | SS-RFA |
| Continuous Learning, Willingness to Learn, Learning Agility (berdiri sendiri) | SS-CLL |
| Attention to Detail, Planning & Organizing, Time Management, Responsibility, Quality Orientation | SS-DAD |
| Leadership & Ownership, Team Management | SS-LSI |
| Collaboration & Teamwork, Coordination, Interpersonal Skills | SS-EAL |
| Communication, Presentation, Technical/English/Cross-Cultural Communication | SS-X-KOM |
| Customer Orientation | SS-SVC |
| Independence & Self-Management, Work Ethic | SS-MSA |
| Cost Awareness, Performance Management | SS-RMO |

### 3.5 Pemetaan istilah hard skill khusus

| Istilah di lowongan | Kode |
| --- | --- |
| Business process auditing, perbaikan proses audit | HS-PRC |
| Rencana BCP/DRP, kebijakan pemulihan bencana (tata kelola) | HS-RSK |
| Implementasi backup dan disaster recovery (teknis) | HS-INF |
| Reverse engineering, analisis malware | HS-IR |
| Engineering delivery life cycle | HS-SDLC |
| Business Impact Project | HS-PM |
| Event Driven Architecture | HS-ARC |
| Rencana strategis TI, studi kelayakan | HS-EA |
| Warehouse Management System (WMS) | HS-ERP |
| Peramalan permintaan pasar; analisis, monitoring, dan peramalan inventori | HS-DAT |
| Excel untuk analisis data | HS-DAT |
| Sistem operasi berbasis Linux | HS-INF |
| Secure software development | HS-SEC |
| Odoo UI JavaScript framework | HS-WEB |
| Supporting quality assurance proyek TI | HS-TST |
| Poin yang hanya berisi jaringan (data center network, DNS/DHCP, DR jaringan) | HS-NET |

---

## 4. Rumus perhitungan

Metode: Simple Additive Weighting (SAW). Semua skor bernilai 0–1.

### 4.1 Frekuensi dan bobot kompetensi

```
F_k = Σ_lowongan nilai_sifat_k          w_k = F_k ÷ ΣF
```

ΣF dihitung terpisah untuk hard skill dan soft skill. **Sistem menyimpan F dan menghitung w = F ÷ ΣF tanpa pembulatan.** Bobot di dokumen ini ditampilkan 3 desimal, jadi jumlah yang terlihat bisa sedikit berbeda dari 1. Kolom bobot di seed sudah dibulatkan 4 desimal dengan total tepat 1,0000 per jenis, untuk keperluan tampilan atau kolom DECIMAL(5,4).

### 4.2 Konversi indeks mata kuliah

Memakai indeks nilai resmi Telkom University, dinormalisasi dengan pembagian nilai maksimum (normalisasi benefit SAW).

| Indeks | A | AB | B | BC | C | D | E |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Nilai bobot | 4 | 3,5 | 3 | 2,5 | 2 | 1 | 0 |
| Nilai 0–1 | 1,000 | 0,875 | 0,750 | 0,625 | 0,500 | 0,250 | 0,000 |

### 4.3 Skor akademik A_k

```
A_k = [ Σ_m (indeks_m × SKS_m × f_m) ÷ Σ_m (SKS_m × f_m) ] ÷ 4
```

| Simbol | Arti |
| --- | --- |
| m | MK yang dipetakan ke kompetensi k (Bagian 7) dan sudah diambil (sudah_diambil = 1) |
| indeks_m | Nilai bobot MK m (A = 4 … E = 0) |
| SKS_m | Jumlah SKS MK m (dari tabel mata_kuliah) |
| f_m | Faktor pemetaan: hard skill utama 1,0; hard skill pendukung 0,5; soft skill 0,5 |

- MK dengan sudah_diambil = 0 dikeluarkan dari pembilang dan penyebut.
- A_k **tidak tersedia** bila kompetensi k tidak dipetakan ke MK mana pun, atau belum ada MK terpetakan yang diambil.

*Contoh:* HS-DB dipetakan ke Basis Data (utama, nilai AB) dan DWBI (pendukung, nilai B), masing-masing dimisalkan 3 SKS. A = [(3,5×3×1,0 + 3×3×0,5) ÷ (3×1,0 + 3×0,5)] ÷ 4 = 0,833.

### 4.4 Skor kegiatan N_k

```
kontribusi_i,k = skor_i × f_tag
B_k,c          = min( Σ_{i ∈ kategori c} kontribusi_i,k , batas_c )
N_k            = min( Σ_c B_k,c ÷ 10 , 1 )
```

| Simbol | Arti |
| --- | --- |
| skor_i | Skor kegiatan i sesuai rubrik kategori (Bagian 9.1) |
| f_tag | 1,0 bila k tag utama kegiatan i; 0,5 bila tag pendukung |
| batas_c | Batas per kompetensi kategori c (Bagian 9.1) |
| 10 | Pembagi T = batas kategori tertinggi (MAGANG) |

- Hanya kegiatan berstatus diverifikasi yang dihitung.
- Setiap kegiatan punya tepat 1 tag hard skill utama dan maksimal 2 pendukung. Aturan yang sama berlaku untuk soft skill (maksimal 3 + 3 tag).

### 4.5 Skor gabungan S_k

```
S_k = α · A_k + (1 − α) · N_k     bila A_k tersedia
S_k = N_k                          bila A_k tidak tersedia
```

α = 0,6, mengikuti proporsi β = 0,6/0,4 yang disahkan Kaprodi. Bila A_k tidak tersedia, seluruh skor diambil dari kegiatan. A_k tidak diisi 0, supaya mahasiswa tidak kehilangan 60% skor untuk kompetensi yang belum atau tidak diajarkan kurikulum.

*Contoh:* A_k = 0,833 dan N_k = 0,40 → S_k = 0,6×0,833 + 0,4×0,40 = 0,660.

### 4.6 Nilai preferensi, gap, dan status

```
V_hard = Σ_{k∈HS} w_k S_k      V_soft = Σ_{k∈SS} w_k S_k
V      = β V_hard + (1 − β) V_soft
gap_k  = w_k (1 − S_k)
```

- Mahasiswa **layak** untuk job role bila V ≥ 0,5. Job role dengan V tertinggi menjadi hasil kecocokan utama.
- Status kompetensi: **Kuat** S_k ≥ 0,75; **Terpenuhi** 0,5 ≤ S_k < 0,75; **Belum terpenuhi** S_k < 0,5.
- kompetensi_terpenuhi = jumlah kompetensi job role (w_k > 0) dengan S_k ≥ 0,5, ditampilkan sebagai "x dari n kompetensi".
- Gap prioritas = kompetensi berstatus belum terpenuhi, diurutkan dari gap_k terbesar. Tampilkan maksimal 3 hard skill dan 3 soft skill.

### 4.7 Skor per peminatan

```
skor_peminatan_p = max( V_j )   untuk job role j di peminatan p
```

Bila skor dua peminatan sama, peminatan dengan rata-rata V lebih tinggi ditampilkan lebih dulu.

### 4.8 Urutan perhitungan di sistem

1. w_k = F_k ÷ ΣF, dihitung ulang hanya bila data lowongan berubah.
2. A_k dari nilai MK dan pemetaan MK.
3. N_k dari kegiatan terverifikasi dan tag-nya, dihitung ulang setiap Prodi memverifikasi kegiatan.
4. S_k.
5. Per job role: V_hard, V_soft, V, kelayakan, gap_k, status.
6. Per peminatan: skor peminatan.

---

## 5. Master peminatan, job role, dan mata kuliah

| Kode | Peminatan | Job role (kode) | Mata kuliah wajib (kode) |
| --- | --- | --- | --- |
| EISD | Enterprise Intelligent and Systems Development | Software Engineer (SE); IT Project Manager (ITPM); Product Designer (PD) | Analisis dan Perancangan Sistem Informasi (MK-APSI); Pemrograman Berorientasi Objek (MK-PBO); Web Application Development (MK-WAD); Proyek Perangkat Lunak (MK-PPL) |
| EDM | Enterprise Data Management | Data Analyst (DA); Data Architect (DARC); Data Engineer (DE) | Algoritma Pemrograman (MK-ALPRO); Basis Data (MK-BD); Data Mining (MK-DM); Data Warehouse and Business Intelligence (MK-DWBI) |
| SAG | System Architecture and Governance | IT Governance (ITG); Enterprise Architect (EA); IT Auditor (ITA) | Pengantar Sistem Informasi (MK-PSI); Pemodelan Proses Bisnis (MK-PPB); Rekayasa Proses Bisnis (MK-RPB); Tata Kelola (MK-TK); Enterprise Architecture (MK-EAR) |
| EIM | Enterprise Infrastructure Management | Network Engineer (NE); Cybersecurity Engineer (CSE); Cloud Computing Engineer (CCE) | Jaringan Komputer (MK-JK); Sistem Operasi (MK-SO); Keamanan Sistem Informasi (MK-KSI) |
| ERP | Enterprise Resource Planning | Functional Consultant (FC); Technical Consultant (TC); SCM/Logistic Officer (SCM) | Sistem Enterprise (MK-SE); Supply Chain Management (MK-SCM); Human Resource (MK-HR); Accounting (MK-AC) |

Kode mata kuliah resmi dan SKS diambil dari Kurikulum 2024 di tabel mata_kuliah. Kode di atas adalah kode singkat dokumen ini dan dipakai sebagai kunci di seed.

---

## 6. Master kode kompetensi

Master berisi 51 kompetensi: 38 hard skill dan 13 soft skill. Seluruh poin lowongan dapat dipetakan ke 51 kode ini, sehingga tidak ada kode baru.

### 6.1 Hard skill

| No | Kode | Kompetensi |
| --- | --- | --- |
| 1 | HS-PRG | Pemrograman & Scripting |
| 2 | HS-WEB | Pengembangan Web & API |
| 3 | HS-ALG | Algoritma & Struktur Data |
| 4 | HS-SDS | Desain Perangkat Lunak (OOP, design patterns) |
| 5 | HS-DB | Basis Data & SQL |
| 6 | HS-CLD | Cloud & Sistem Terdistribusi |
| 7 | HS-SDLC | SDLC, CI/CD & Version Control |
| 8 | HS-TST | Testing & Debugging |
| 9 | HS-DAT | Analisis Data |
| 10 | HS-VIS | Visualisasi Data & Business Intelligence |
| 11 | HS-STAT | Statistik & Eksperimen (A/B test) |
| 12 | HS-DMOD | Pemodelan Data & Data Warehouse |
| 13 | HS-ETL | Pipeline Data & ETL |
| 14 | HS-BIG | Big Data & Streaming (Hadoop, Spark, Kafka) |
| 15 | HS-ARC | Arsitektur Solusi & Data |
| 16 | HS-INF | Server, OS, storage & virtualisasi |
| 17 | HS-AI | AI/ML & AI Tools |
| 18 | HS-PM | Manajemen Proyek/Program |
| 19 | HS-REQ | Analisis Kebutuhan & Requirement |
| 20 | HS-PRC | Analisis, pemetaan & perbaikan proses bisnis |
| 21 | HS-DOC | Dokumentasi Teknis |
| 22 | HS-UXD | Desain UX/Interaksi (termasuk design thinking) |
| 23 | HS-PRT | Prototyping & Design Tools |
| 24 | HS-NET | Jaringan komputer (routing, switching, TCP/IP, WAN, wireless) |
| 25 | HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) |
| 26 | HS-IR | Deteksi, respons insiden & forensik (SIEM, analisis ancaman) |
| 27 | HS-OPS | Operasi TI, monitoring & troubleshooting |
| 28 | HS-IAC | Infrastructure as Code & otomasi infrastruktur |
| 29 | HS-GOV | Tata kelola TI (COBIT, ITIL, kebijakan & standar TI) |
| 30 | HS-RSK | Manajemen risiko & kontrol TI |
| 31 | HS-CMP | Kepatuhan regulasi & standar |
| 32 | HS-AUD | Audit TI & pengujian kontrol |
| 33 | HS-EA | Arsitektur enterprise & strategi TI (TOGAF, roadmap) |
| 34 | HS-ERP | Sistem enterprise: implementasi & konfigurasi ERP/CRM/WMS |
| 35 | HS-INT | Integrasi sistem, API & migrasi data |
| 36 | HS-ACC | Proses akuntansi & keuangan |
| 37 | HS-SCM | Logistik, gudang & supply chain |
| 38 | HS-SUP | Pelatihan & dukungan pengguna |

Definisi HS-INF dan HS-PRC diperbarui di v1.3. Jaringan memakai HS-NET, bukan HS-INF.

### 6.2 Soft skill

| No | Kode | Kompetensi | Acuan |
| --- | --- | --- | --- |
| 1 | SS-ANL | Analytical thinking | WEF |
| 2 | SS-CRE | Creative thinking | WEF |
| 3 | SS-RFA | Resilience, flexibility and agility | WEF |
| 4 | SS-CLL | Curiosity and lifelong learning | WEF |
| 5 | SS-DAD | Dependability and attention to detail | WEF |
| 6 | SS-LSI | Leadership and social influence | WEF |
| 7 | SS-EAL | Empathy and active listening | WEF |
| 8 | SS-SYS | Systems thinking | WEF |
| 9 | SS-MSA | Motivation and self-awareness | WEF |
| 10 | SS-TCH | Teaching and mentoring | WEF |
| 11 | SS-SVC | Service orientation and customer service | WEF |
| 12 | SS-RMO | Resource management and operations | WEF |
| 13 | SS-X-KOM | Komunikasi | Ekstensi lokal |

SS-X-KOM ditambahkan secara lokal karena komunikasi sering diminta lowongan tetapi tidak termasuk daftar soft skill WEF.

---

## 7. Pemetaan mata kuliah ke kompetensi

Pemetaan ini disusun dari analisis kebutuhan kompetensi job role (Bagian 8) terhadap isi tiap MK. Aturannya:
- Setiap MK dipetakan hanya ke kode yang diajarkan di MK itu **dan** dibutuhkan minimal satu job role.
- **Utama** (f = 1,0) adalah kompetensi inti MK. **Pendukung** (f = 0,5) adalah kompetensi yang ikut terlatih tetapi bukan fokus MK. **Soft** (f = 0,5) karena nilai MK hanya mencerminkan soft skill secara tidak langsung.
- PSI dan HR tidak punya hard skill utama. PSI adalah MK pengantar, dan master kompetensi tidak punya kode SDM/HR.

| Peminatan | MK (kode) | Hard utama (f = 1,0) | Hard pendukung (f = 0,5) | Soft (f = 0,5) | Dasar pemetaan |
| --- | --- | --- | --- | --- | --- |
| EISD | Analisis dan Perancangan Sistem Informasi (MK-APSI) | HS-REQ, HS-SDS | HS-DMOD, HS-DOC, HS-PRC | SS-ANL, SS-SYS, SS-X-KOM | Analisis kebutuhan, pemodelan UML/ERD, dan dokumen perancangan sistem |
| EISD | Pemrograman Berorientasi Objek (MK-PBO) | HS-PRG, HS-SDS | HS-ALG, HS-TST | SS-ANL, SS-DAD | Pemrograman Java/OOP, class design, dan unit test dasar |
| EISD | Web Application Development (MK-WAD) | HS-WEB, HS-PRG | HS-DB, HS-INT, HS-SDLC, HS-TST | SS-CRE, SS-RFA | Aplikasi web dan API, koneksi basis data, version control |
| EISD | Proyek Perangkat Lunak (MK-PPL) | HS-PM, HS-SDLC | HS-DOC, HS-PRG, HS-REQ, HS-TST | SS-DAD, SS-EAL, SS-LSI, SS-RMO, SS-X-KOM | Proyek tim end-to-end: perencanaan, SDLC, pengujian, dan dokumentasi |
| EDM | Algoritma Pemrograman (MK-ALPRO) | HS-ALG, HS-PRG | – | SS-ANL, SS-CRE | Logika, algoritma, dan struktur data dasar |
| EDM | Basis Data (MK-BD) | HS-DB, HS-DMOD | – | SS-ANL, SS-DAD | Perancangan basis data relasional, normalisasi, dan SQL |
| EDM | Data Mining (MK-DM) | HS-AI, HS-DAT | HS-PRG, HS-STAT, HS-VIS | SS-ANL, SS-CLL, SS-CRE | Praproses data, klasifikasi/klaster, dan evaluasi model |
| EDM | Data Warehouse and Business Intelligence (MK-DWBI) | HS-DMOD, HS-ETL, HS-VIS | HS-ARC, HS-DAT, HS-DB | SS-ANL, SS-SYS | Skema dimensional, ETL, dan dashboard BI |
| SAG | Pengantar Sistem Informasi (MK-PSI) | – | HS-ERP, HS-PRC | SS-CLL, SS-SYS | Pengantar konsep dan jenis sistem informasi (MK pengantar, tanpa hard skill utama) |
| SAG | Pemodelan Proses Bisnis (MK-PPB) | HS-PRC | HS-DOC, HS-REQ | SS-ANL, SS-SYS | Pemodelan proses (BPMN) dan analisis as-is/to-be |
| SAG | Rekayasa Proses Bisnis (MK-RPB) | HS-PRC | HS-ERP, HS-REQ | SS-ANL, SS-CRE, SS-SYS | Perancangan ulang dan perbaikan proses bisnis |
| SAG | Tata Kelola (MK-TK) | HS-AUD, HS-GOV, HS-RSK | HS-CMP, HS-DOC | SS-DAD, SS-SYS, SS-X-KOM | Tata kelola TI (COBIT/ITIL), manajemen risiko, dan asesmen/audit kontrol |
| SAG | Enterprise Architecture (MK-EAR) | HS-ARC, HS-EA | HS-DOC, HS-GOV, HS-INT, HS-REQ | SS-ANL, SS-LSI, SS-SYS | Arsitektur enterprise (TOGAF), roadmap TI, dan arsitektur solusi |
| EIM | Jaringan Komputer (MK-JK) | HS-NET | HS-INF, HS-OPS, HS-SEC | SS-ANL, SS-DAD | TCP/IP, routing, switching, dan konfigurasi jaringan |
| EIM | Sistem Operasi (MK-SO) | HS-INF, HS-OPS | HS-PRG, HS-SEC | SS-ANL, SS-DAD | Konsep OS, administrasi Linux, proses dan storage, shell scripting |
| EIM | Keamanan Sistem Informasi (MK-KSI) | HS-IR, HS-SEC | HS-CMP, HS-NET, HS-RSK | SS-ANL, SS-DAD, SS-SYS | Kontrol keamanan, analisis ancaman, dan respons insiden |
| ERP | Sistem Enterprise (MK-SE) | HS-ERP | HS-INT, HS-PRC, HS-REQ | SS-EAL, SS-SYS | Konsep dan konfigurasi ERP, integrasi modul, dan proses bisnis terintegrasi |
| ERP | Supply Chain Management (MK-SCM) | HS-SCM | HS-DAT, HS-ERP, HS-PRC | SS-ANL, SS-RMO | Logistik, persediaan, peramalan permintaan, dan modul SCM |
| ERP | Human Resource (MK-HR) | – | HS-ERP, HS-PRC | SS-EAL, SS-LSI, SS-RMO | Proses MSDM dan modul HR (tanpa hard skill utama karena master tidak punya kode SDM/HR) |
| ERP | Accounting (MK-AC) | HS-ACC | HS-DAT, HS-ERP | SS-ANL, SS-DAD | Siklus akuntansi, laporan keuangan, dan modul keuangan ERP |

Total **131 baris pemetaan** untuk 20 MK. Seed menyimpan satu baris per pasangan (MK, kompetensi) dengan kolom kategori (utama/pendukung/soft) dan f.

### 7.1 Cakupan per kompetensi

| Kode | MK utama | MK pendukung / soft |
| --- | --- | --- |
| HS-PRG | MK-PBO, MK-WAD, MK-ALPRO | MK-PPL, MK-DM, MK-SO |
| HS-WEB | MK-WAD | – |
| HS-ALG | MK-ALPRO | MK-PBO |
| HS-SDS | MK-APSI, MK-PBO | – |
| HS-DB | MK-BD | MK-WAD, MK-DWBI |
| HS-SDLC | MK-PPL | MK-WAD |
| HS-TST | – | MK-PBO, MK-WAD, MK-PPL |
| HS-DAT | MK-DM | MK-DWBI, MK-SCM, MK-AC |
| HS-VIS | MK-DWBI | MK-DM |
| HS-STAT | – | MK-DM |
| HS-DMOD | MK-BD, MK-DWBI | MK-APSI |
| HS-ETL | MK-DWBI | – |
| HS-ARC | MK-EAR | MK-DWBI |
| HS-INF | MK-SO | MK-JK |
| HS-AI | MK-DM | – |
| HS-PM | MK-PPL | – |
| HS-REQ | MK-APSI | MK-PPL, MK-PPB, MK-RPB, MK-EAR, MK-SE |
| HS-PRC | MK-PPB, MK-RPB | MK-APSI, MK-PSI, MK-SE, MK-SCM, MK-HR |
| HS-DOC | – | MK-APSI, MK-PPL, MK-PPB, MK-TK, MK-EAR |
| HS-NET | MK-JK | MK-KSI |
| HS-SEC | MK-KSI | MK-JK, MK-SO |
| HS-IR | MK-KSI | – |
| HS-OPS | MK-SO | MK-JK |
| HS-GOV | MK-TK | MK-EAR |
| HS-RSK | MK-TK | MK-KSI |
| HS-CMP | – | MK-TK, MK-KSI |
| HS-AUD | MK-TK | – |
| HS-EA | MK-EAR | – |
| HS-ERP | MK-SE | MK-PSI, MK-RPB, MK-SCM, MK-HR, MK-AC |
| HS-INT | – | MK-WAD, MK-EAR, MK-SE |
| HS-ACC | MK-AC | – |
| HS-SCM | MK-SCM | – |
| SS-ANL | – | MK-APSI, MK-PBO, MK-ALPRO, MK-BD, MK-DM, MK-DWBI, MK-PPB, MK-RPB, MK-EAR, MK-JK, MK-SO, MK-KSI, MK-SCM, MK-AC |
| SS-CRE | – | MK-WAD, MK-ALPRO, MK-DM, MK-RPB |
| SS-RFA | – | MK-WAD |
| SS-CLL | – | MK-DM, MK-PSI |
| SS-DAD | – | MK-PBO, MK-PPL, MK-BD, MK-TK, MK-JK, MK-SO, MK-KSI, MK-AC |
| SS-LSI | – | MK-PPL, MK-EAR, MK-HR |
| SS-EAL | – | MK-PPL, MK-SE, MK-HR |
| SS-SYS | – | MK-APSI, MK-DWBI, MK-PSI, MK-PPB, MK-RPB, MK-TK, MK-EAR, MK-KSI, MK-SE |
| SS-RMO | – | MK-PPL, MK-SCM, MK-HR |
| SS-X-KOM | – | MK-APSI, MK-PPL, MK-TK |

**Kompetensi tanpa MK (9):** HS-BIG, HS-CLD, HS-IAC, HS-PRT, HS-SUP, HS-UXD, SS-MSA, SS-SVC, SS-TCH. Untuk kompetensi ini A_k tidak tersedia, sehingga S_k = N_k (Bagian 4.5). Lihat B-1.

---

## 8. Bobot kompetensi per job role

Bila beberapa kompetensi berbobot sama, urutannya mengikuti abjad kode. Ketiga lowongan per job role ada di Lampiran A.

### 8.1 Ringkasan

| Peminatan | Job role | 3 hard skill bobot tertinggi | ΣF hard | ΣF soft |
| --- | --- | --- | --- | --- |
| EISD | Software Engineer | HS-AI (0,122); HS-CLD (0,122); HS-PRG (0,122) | 49 | 12 |
| EISD | IT Project Manager | HS-PM (0,188); HS-DAT (0,125); HS-REQ (0,125) | 32 | 14 |
| EISD | Product Designer | HS-UXD (0,273); HS-AI (0,182); HS-PRT (0,182) | 22 | 19 |
| EDM | Data Analyst | HS-DAT (0,188); HS-PRC (0,156); HS-VIS (0,156) | 32 | 18 |
| EDM | Data Architect | HS-ARC (0,162); HS-CLD (0,162); HS-AI (0,135) | 37 | 15 |
| EDM | Data Engineer | HS-BIG (0,102); HS-CLD (0,102); HS-ETL (0,102) | 59 | 17 |
| SAG | IT Governance | HS-AUD (0,118); HS-CMP (0,118); HS-GOV (0,118) | 34 | 17 |
| SAG | Enterprise Architect | HS-ARC (0,125); HS-EA (0,125); HS-CMP (0,083) | 48 | 18 |
| SAG | IT Auditor | HS-AUD (0,140); HS-RSK (0,140); HS-PRC (0,116) | 43 | 23 |
| EIM | Network Engineer | HS-NET (0,200); HS-OPS (0,200); HS-SEC (0,167) | 30 | 9 |
| EIM | Cybersecurity Engineer | HS-SEC (0,194); HS-IR (0,129); HS-AUD (0,065) | 31 | 16 |
| EIM | Cloud Computing Engineer | HS-CLD (0,167); HS-OPS (0,167); HS-SEC (0,167) | 36 | 12 |
| ERP | Functional Consultant | HS-DOC (0,143); HS-ERP (0,143); HS-PRC (0,143) | 42 | 18 |
| ERP | Technical Consultant | HS-DOC (0,103); HS-ERP (0,103); HS-PRG (0,103) | 58 | 13 |
| ERP | SCM/Logistic Officer | HS-SCM (0,400); HS-DAT (0,267); HS-PRC (0,267) | 15 | 14 |

Rentang ΣF hard skill: 15–59. ΣF terkecil ada pada SCM/Logistic Officer (15) dan Product Designer (22), karena lowongannya pendek dan terfokus.

### 8.2 EISD — Enterprise Intelligent and Systems Development

**Software Engineer — Hard skill (ΣF = 49)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-AI | AI/ML & AI Tools | 6 | 0,122 |
| HS-CLD | Cloud & Sistem Terdistribusi | 6 | 0,122 |
| HS-PRG | Pemrograman & Scripting | 6 | 0,122 |
| HS-SDLC | SDLC, CI/CD & Version Control | 6 | 0,122 |
| HS-SDS | Desain Perangkat Lunak (OOP, design patterns) | 6 | 0,122 |
| HS-DB | Basis Data & SQL | 4 | 0,082 |
| HS-TST | Testing & Debugging | 3 | 0,061 |
| HS-ALG | Algoritma & Struktur Data | 2 | 0,041 |
| HS-DOC | Dokumentasi Teknis | 2 | 0,041 |
| HS-IAC | Infrastructure as Code & otomasi infrastruktur | 2 | 0,041 |
| HS-INF | Server, OS, storage & virtualisasi | 2 | 0,041 |
| HS-OPS | Operasi TI, monitoring & troubleshooting | 2 | 0,041 |
| HS-WEB | Pengembangan Web & API | 2 | 0,041 |

**Software Engineer — Soft skill (ΣF = 12)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-ANL | Analytical thinking | 2 | 0,167 |
| SS-CLL | Curiosity and lifelong learning | 2 | 0,167 |
| SS-EAL | Empathy and active listening | 2 | 0,167 |
| SS-RFA | Resilience, flexibility and agility | 2 | 0,167 |
| SS-CRE | Creative thinking | 1 | 0,083 |
| SS-DAD | Dependability and attention to detail | 1 | 0,083 |
| SS-LSI | Leadership and social influence | 1 | 0,083 |
| SS-X-KOM | Komunikasi | 1 | 0,083 |

**IT Project Manager — Hard skill (ΣF = 32)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-PM | Manajemen Proyek/Program | 6 | 0,188 |
| HS-DAT | Analisis Data | 4 | 0,125 |
| HS-REQ | Analisis Kebutuhan & Requirement | 4 | 0,125 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 3 | 0,094 |
| HS-AI | AI/ML & AI Tools | 2 | 0,062 |
| HS-DB | Basis Data & SQL | 2 | 0,062 |
| HS-DOC | Dokumentasi Teknis | 2 | 0,062 |
| HS-ETL | Pipeline Data & ETL | 2 | 0,062 |
| HS-PRG | Pemrograman & Scripting | 2 | 0,062 |
| HS-TST | Testing & Debugging | 2 | 0,062 |
| HS-VIS | Visualisasi Data & Business Intelligence | 2 | 0,062 |
| HS-SDLC | SDLC, CI/CD & Version Control | 1 | 0,031 |

**IT Project Manager — Soft skill (ΣF = 14)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-EAL | Empathy and active listening | 4 | 0,286 |
| SS-X-KOM | Komunikasi | 4 | 0,286 |
| SS-LSI | Leadership and social influence | 3 | 0,214 |
| SS-ANL | Analytical thinking | 2 | 0,143 |
| SS-DAD | Dependability and attention to detail | 1 | 0,071 |

**Product Designer — Hard skill (ΣF = 22)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-UXD | Desain UX/Interaksi (termasuk design thinking) | 6 | 0,273 |
| HS-AI | AI/ML & AI Tools | 4 | 0,182 |
| HS-PRT | Prototyping & Design Tools | 4 | 0,182 |
| HS-REQ | Analisis Kebutuhan & Requirement | 4 | 0,182 |
| HS-DB | Basis Data & SQL | 2 | 0,091 |
| HS-PM | Manajemen Proyek/Program | 2 | 0,091 |

**Product Designer — Soft skill (ΣF = 19)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-EAL | Empathy and active listening | 5 | 0,263 |
| SS-ANL | Analytical thinking | 3 | 0,158 |
| SS-RFA | Resilience, flexibility and agility | 3 | 0,158 |
| SS-CLL | Curiosity and lifelong learning | 2 | 0,105 |
| SS-DAD | Dependability and attention to detail | 2 | 0,105 |
| SS-X-KOM | Komunikasi | 2 | 0,105 |
| SS-CRE | Creative thinking | 1 | 0,053 |
| SS-LSI | Leadership and social influence | 1 | 0,053 |

### 8.3 EDM — Enterprise Data Management

**Data Analyst — Hard skill (ΣF = 32)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-DAT | Analisis Data | 6 | 0,188 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 5 | 0,156 |
| HS-VIS | Visualisasi Data & Business Intelligence | 5 | 0,156 |
| HS-DB | Basis Data & SQL | 4 | 0,125 |
| HS-AI | AI/ML & AI Tools | 2 | 0,062 |
| HS-ETL | Pipeline Data & ETL | 2 | 0,062 |
| HS-PM | Manajemen Proyek/Program | 2 | 0,062 |
| HS-REQ | Analisis Kebutuhan & Requirement | 2 | 0,062 |
| HS-STAT | Statistik & Eksperimen (A/B test) | 2 | 0,062 |
| HS-BIG | Big Data & Streaming (Hadoop, Spark, Kafka) | 1 | 0,031 |
| HS-DMOD | Pemodelan Data & Data Warehouse | 1 | 0,031 |

**Data Analyst — Soft skill (ΣF = 18)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-ANL | Analytical thinking | 4 | 0,222 |
| SS-EAL | Empathy and active listening | 4 | 0,222 |
| SS-X-KOM | Komunikasi | 4 | 0,222 |
| SS-CLL | Curiosity and lifelong learning | 2 | 0,111 |
| SS-DAD | Dependability and attention to detail | 2 | 0,111 |
| SS-CRE | Creative thinking | 1 | 0,056 |
| SS-LSI | Leadership and social influence | 1 | 0,056 |

**Data Architect — Hard skill (ΣF = 37)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-ARC | Arsitektur Solusi & Data | 6 | 0,162 |
| HS-CLD | Cloud & Sistem Terdistribusi | 6 | 0,162 |
| HS-AI | AI/ML & AI Tools | 5 | 0,135 |
| HS-PRG | Pemrograman & Scripting | 4 | 0,108 |
| HS-BIG | Big Data & Streaming (Hadoop, Spark, Kafka) | 2 | 0,054 |
| HS-ETL | Pipeline Data & ETL | 2 | 0,054 |
| HS-INF | Server, OS, storage & virtualisasi | 2 | 0,054 |
| HS-INT | Integrasi sistem, API & migrasi data | 2 | 0,054 |
| HS-OPS | Operasi TI, monitoring & troubleshooting | 2 | 0,054 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 2 | 0,054 |
| HS-DAT | Analisis Data | 1 | 0,027 |
| HS-DMOD | Pemodelan Data & Data Warehouse | 1 | 0,027 |
| HS-STAT | Statistik & Eksperimen (A/B test) | 1 | 0,027 |
| HS-VIS | Visualisasi Data & Business Intelligence | 1 | 0,027 |

**Data Architect — Soft skill (ΣF = 15)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-EAL | Empathy and active listening | 4 | 0,267 |
| SS-X-KOM | Komunikasi | 4 | 0,267 |
| SS-CLL | Curiosity and lifelong learning | 2 | 0,133 |
| SS-DAD | Dependability and attention to detail | 2 | 0,133 |
| SS-LSI | Leadership and social influence | 2 | 0,133 |
| SS-ANL | Analytical thinking | 1 | 0,067 |

**Data Engineer — Hard skill (ΣF = 59)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-BIG | Big Data & Streaming (Hadoop, Spark, Kafka) | 6 | 0,102 |
| HS-CLD | Cloud & Sistem Terdistribusi | 6 | 0,102 |
| HS-ETL | Pipeline Data & ETL | 6 | 0,102 |
| HS-PRG | Pemrograman & Scripting | 6 | 0,102 |
| HS-ARC | Arsitektur Solusi & Data | 4 | 0,068 |
| HS-DMOD | Pemodelan Data & Data Warehouse | 4 | 0,068 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 4 | 0,068 |
| HS-REQ | Analisis Kebutuhan & Requirement | 4 | 0,068 |
| HS-AI | AI/ML & AI Tools | 3 | 0,051 |
| HS-DB | Basis Data & SQL | 3 | 0,051 |
| HS-DAT | Analisis Data | 2 | 0,034 |
| HS-DOC | Dokumentasi Teknis | 2 | 0,034 |
| HS-INT | Integrasi sistem, API & migrasi data | 2 | 0,034 |
| HS-STAT | Statistik & Eksperimen (A/B test) | 2 | 0,034 |
| HS-TST | Testing & Debugging | 2 | 0,034 |
| HS-VIS | Visualisasi Data & Business Intelligence | 2 | 0,034 |
| HS-SDLC | SDLC, CI/CD & Version Control | 1 | 0,017 |

**Data Engineer — Soft skill (ΣF = 17)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-EAL | Empathy and active listening | 4 | 0,235 |
| SS-ANL | Analytical thinking | 3 | 0,176 |
| SS-DAD | Dependability and attention to detail | 3 | 0,176 |
| SS-CRE | Creative thinking | 2 | 0,118 |
| SS-RFA | Resilience, flexibility and agility | 2 | 0,118 |
| SS-X-KOM | Komunikasi | 2 | 0,118 |
| SS-CLL | Curiosity and lifelong learning | 1 | 0,059 |

### 8.4 SAG — System Architecture and Governance

**IT Governance — Hard skill (ΣF = 34)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-AUD | Audit TI & pengujian kontrol | 4 | 0,118 |
| HS-CMP | Kepatuhan regulasi & standar | 4 | 0,118 |
| HS-GOV | Tata kelola TI (COBIT, ITIL, kebijakan & standar TI) | 4 | 0,118 |
| HS-DAT | Analisis Data | 3 | 0,088 |
| HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) | 3 | 0,088 |
| HS-ACC | Proses akuntansi & keuangan | 2 | 0,059 |
| HS-DOC | Dokumentasi Teknis | 2 | 0,059 |
| HS-EA | Arsitektur enterprise & strategi TI (TOGAF, roadmap) | 2 | 0,059 |
| HS-PM | Manajemen Proyek/Program | 2 | 0,059 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 2 | 0,059 |
| HS-RSK | Manajemen risiko & kontrol TI | 2 | 0,059 |
| HS-AI | AI/ML & AI Tools | 1 | 0,029 |
| HS-DMOD | Pemodelan Data & Data Warehouse | 1 | 0,029 |
| HS-ETL | Pipeline Data & ETL | 1 | 0,029 |
| HS-VIS | Visualisasi Data & Business Intelligence | 1 | 0,029 |

**IT Governance — Soft skill (ΣF = 17)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-X-KOM | Komunikasi | 3 | 0,176 |
| SS-DAD | Dependability and attention to detail | 2 | 0,118 |
| SS-EAL | Empathy and active listening | 2 | 0,118 |
| SS-MSA | Motivation and self-awareness | 2 | 0,118 |
| SS-RFA | Resilience, flexibility and agility | 2 | 0,118 |
| SS-SVC | Service orientation and customer service | 2 | 0,118 |
| SS-ANL | Analytical thinking | 1 | 0,059 |
| SS-CLL | Curiosity and lifelong learning | 1 | 0,059 |
| SS-CRE | Creative thinking | 1 | 0,059 |
| SS-LSI | Leadership and social influence | 1 | 0,059 |

**Enterprise Architect — Hard skill (ΣF = 48)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-ARC | Arsitektur Solusi & Data | 6 | 0,125 |
| HS-EA | Arsitektur enterprise & strategi TI (TOGAF, roadmap) | 6 | 0,125 |
| HS-CMP | Kepatuhan regulasi & standar | 4 | 0,083 |
| HS-DOC | Dokumentasi Teknis | 4 | 0,083 |
| HS-GOV | Tata kelola TI (COBIT, ITIL, kebijakan & standar TI) | 4 | 0,083 |
| HS-PM | Manajemen Proyek/Program | 4 | 0,083 |
| HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) | 4 | 0,083 |
| HS-AI | AI/ML & AI Tools | 2 | 0,042 |
| HS-CLD | Cloud & Sistem Terdistribusi | 2 | 0,042 |
| HS-INF | Server, OS, storage & virtualisasi | 2 | 0,042 |
| HS-NET | Jaringan komputer (routing, switching, TCP/IP, WAN, wireless) | 2 | 0,042 |
| HS-REQ | Analisis Kebutuhan & Requirement | 2 | 0,042 |
| HS-RSK | Manajemen risiko & kontrol TI | 2 | 0,042 |
| HS-SDLC | SDLC, CI/CD & Version Control | 2 | 0,042 |
| HS-TST | Testing & Debugging | 2 | 0,042 |

**Enterprise Architect — Soft skill (ΣF = 18)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-EAL | Empathy and active listening | 3 | 0,167 |
| SS-SVC | Service orientation and customer service | 3 | 0,167 |
| SS-X-KOM | Komunikasi | 3 | 0,167 |
| SS-ANL | Analytical thinking | 2 | 0,111 |
| SS-CLL | Curiosity and lifelong learning | 2 | 0,111 |
| SS-DAD | Dependability and attention to detail | 1 | 0,056 |
| SS-LSI | Leadership and social influence | 1 | 0,056 |
| SS-MSA | Motivation and self-awareness | 1 | 0,056 |
| SS-RMO | Resource management and operations | 1 | 0,056 |
| SS-SYS | Systems thinking | 1 | 0,056 |

**IT Auditor — Hard skill (ΣF = 43)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-AUD | Audit TI & pengujian kontrol | 6 | 0,140 |
| HS-RSK | Manajemen risiko & kontrol TI | 6 | 0,140 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 5 | 0,116 |
| HS-DOC | Dokumentasi Teknis | 4 | 0,093 |
| HS-DB | Basis Data & SQL | 3 | 0,070 |
| HS-PRG | Pemrograman & Scripting | 3 | 0,070 |
| HS-VIS | Visualisasi Data & Business Intelligence | 3 | 0,070 |
| HS-ACC | Proses akuntansi & keuangan | 2 | 0,047 |
| HS-AI | AI/ML & AI Tools | 2 | 0,047 |
| HS-DAT | Analisis Data | 2 | 0,047 |
| HS-ERP | Sistem enterprise: implementasi & konfigurasi ERP/CRM/WMS | 2 | 0,047 |
| HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) | 2 | 0,047 |
| HS-CLD | Cloud & Sistem Terdistribusi | 1 | 0,023 |
| HS-NET | Jaringan komputer (routing, switching, TCP/IP, WAN, wireless) | 1 | 0,023 |
| HS-PM | Manajemen Proyek/Program | 1 | 0,023 |

**IT Auditor — Soft skill (ΣF = 23)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-ANL | Analytical thinking | 3 | 0,130 |
| SS-CLL | Curiosity and lifelong learning | 3 | 0,130 |
| SS-EAL | Empathy and active listening | 3 | 0,130 |
| SS-RFA | Resilience, flexibility and agility | 3 | 0,130 |
| SS-X-KOM | Komunikasi | 3 | 0,130 |
| SS-CRE | Creative thinking | 2 | 0,087 |
| SS-DAD | Dependability and attention to detail | 2 | 0,087 |
| SS-LSI | Leadership and social influence | 2 | 0,087 |
| SS-MSA | Motivation and self-awareness | 1 | 0,043 |
| SS-SVC | Service orientation and customer service | 1 | 0,043 |

### 8.5 EIM — Enterprise Infrastructure Management

**Network Engineer — Hard skill (ΣF = 30)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-NET | Jaringan komputer (routing, switching, TCP/IP, WAN, wireless) | 6 | 0,200 |
| HS-OPS | Operasi TI, monitoring & troubleshooting | 6 | 0,200 |
| HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) | 5 | 0,167 |
| HS-DOC | Dokumentasi Teknis | 4 | 0,133 |
| HS-SUP | Pelatihan & dukungan pengguna | 4 | 0,133 |
| HS-CMP | Kepatuhan regulasi & standar | 2 | 0,067 |
| HS-RSK | Manajemen risiko & kontrol TI | 2 | 0,067 |
| HS-INF | Server, OS, storage & virtualisasi | 1 | 0,033 |

**Network Engineer — Soft skill (ΣF = 9)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-EAL | Empathy and active listening | 2 | 0,222 |
| SS-X-KOM | Komunikasi | 2 | 0,222 |
| SS-ANL | Analytical thinking | 1 | 0,111 |
| SS-CLL | Curiosity and lifelong learning | 1 | 0,111 |
| SS-DAD | Dependability and attention to detail | 1 | 0,111 |
| SS-RFA | Resilience, flexibility and agility | 1 | 0,111 |
| SS-SVC | Service orientation and customer service | 1 | 0,111 |

**Cybersecurity Engineer — Hard skill (ΣF = 31)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) | 6 | 0,194 |
| HS-IR | Deteksi, respons insiden & forensik (SIEM, analisis ancaman) | 4 | 0,129 |
| HS-AUD | Audit TI & pengujian kontrol | 2 | 0,065 |
| HS-CMP | Kepatuhan regulasi & standar | 2 | 0,065 |
| HS-DOC | Dokumentasi Teknis | 2 | 0,065 |
| HS-GOV | Tata kelola TI (COBIT, ITIL, kebijakan & standar TI) | 2 | 0,065 |
| HS-NET | Jaringan komputer (routing, switching, TCP/IP, WAN, wireless) | 2 | 0,065 |
| HS-PM | Manajemen Proyek/Program | 2 | 0,065 |
| HS-PRG | Pemrograman & Scripting | 2 | 0,065 |
| HS-RSK | Manajemen risiko & kontrol TI | 2 | 0,065 |
| HS-SDLC | SDLC, CI/CD & Version Control | 2 | 0,065 |
| HS-SDS | Desain Perangkat Lunak (OOP, design patterns) | 2 | 0,065 |
| HS-ARC | Arsitektur Solusi & Data | 1 | 0,032 |

**Cybersecurity Engineer — Soft skill (ΣF = 16)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-ANL | Analytical thinking | 3 | 0,188 |
| SS-CLL | Curiosity and lifelong learning | 2 | 0,125 |
| SS-CRE | Creative thinking | 2 | 0,125 |
| SS-EAL | Empathy and active listening | 2 | 0,125 |
| SS-X-KOM | Komunikasi | 2 | 0,125 |
| SS-DAD | Dependability and attention to detail | 1 | 0,062 |
| SS-LSI | Leadership and social influence | 1 | 0,062 |
| SS-MSA | Motivation and self-awareness | 1 | 0,062 |
| SS-RFA | Resilience, flexibility and agility | 1 | 0,062 |
| SS-TCH | Teaching and mentoring | 1 | 0,062 |

**Cloud Computing Engineer — Hard skill (ΣF = 36)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-CLD | Cloud & Sistem Terdistribusi | 6 | 0,167 |
| HS-OPS | Operasi TI, monitoring & troubleshooting | 6 | 0,167 |
| HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) | 6 | 0,167 |
| HS-DOC | Dokumentasi Teknis | 4 | 0,111 |
| HS-INF | Server, OS, storage & virtualisasi | 4 | 0,111 |
| HS-IAC | Infrastructure as Code & otomasi infrastruktur | 2 | 0,056 |
| HS-INT | Integrasi sistem, API & migrasi data | 2 | 0,056 |
| HS-PRG | Pemrograman & Scripting | 2 | 0,056 |
| HS-SDLC | SDLC, CI/CD & Version Control | 2 | 0,056 |
| HS-SUP | Pelatihan & dukungan pengguna | 2 | 0,056 |

**Cloud Computing Engineer — Soft skill (ΣF = 12)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-ANL | Analytical thinking | 2 | 0,167 |
| SS-CLL | Curiosity and lifelong learning | 2 | 0,167 |
| SS-DAD | Dependability and attention to detail | 2 | 0,167 |
| SS-EAL | Empathy and active listening | 2 | 0,167 |
| SS-MSA | Motivation and self-awareness | 1 | 0,083 |
| SS-RFA | Resilience, flexibility and agility | 1 | 0,083 |
| SS-SVC | Service orientation and customer service | 1 | 0,083 |
| SS-X-KOM | Komunikasi | 1 | 0,083 |

### 8.6 ERP — Enterprise Resource Planning

**Functional Consultant — Hard skill (ΣF = 42)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-DOC | Dokumentasi Teknis | 6 | 0,143 |
| HS-ERP | Sistem enterprise: implementasi & konfigurasi ERP/CRM/WMS | 6 | 0,143 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 6 | 0,143 |
| HS-REQ | Analisis Kebutuhan & Requirement | 6 | 0,143 |
| HS-SUP | Pelatihan & dukungan pengguna | 6 | 0,143 |
| HS-TST | Testing & Debugging | 4 | 0,095 |
| HS-ACC | Proses akuntansi & keuangan | 2 | 0,048 |
| HS-OPS | Operasi TI, monitoring & troubleshooting | 2 | 0,048 |
| HS-PM | Manajemen Proyek/Program | 2 | 0,048 |
| HS-INF | Server, OS, storage & virtualisasi | 1 | 0,024 |
| HS-SCM | Logistik, gudang & supply chain | 1 | 0,024 |

**Functional Consultant — Soft skill (ΣF = 18)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-CLL | Curiosity and lifelong learning | 3 | 0,167 |
| SS-EAL | Empathy and active listening | 3 | 0,167 |
| SS-ANL | Analytical thinking | 2 | 0,111 |
| SS-DAD | Dependability and attention to detail | 2 | 0,111 |
| SS-MSA | Motivation and self-awareness | 2 | 0,111 |
| SS-X-KOM | Komunikasi | 2 | 0,111 |
| SS-CRE | Creative thinking | 1 | 0,056 |
| SS-LSI | Leadership and social influence | 1 | 0,056 |
| SS-RFA | Resilience, flexibility and agility | 1 | 0,056 |
| SS-SVC | Service orientation and customer service | 1 | 0,056 |

**Technical Consultant — Hard skill (ΣF = 58)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-DOC | Dokumentasi Teknis | 6 | 0,103 |
| HS-ERP | Sistem enterprise: implementasi & konfigurasi ERP/CRM/WMS | 6 | 0,103 |
| HS-PRG | Pemrograman & Scripting | 6 | 0,103 |
| HS-REQ | Analisis Kebutuhan & Requirement | 6 | 0,103 |
| HS-DB | Basis Data & SQL | 5 | 0,086 |
| HS-INT | Integrasi sistem, API & migrasi data | 4 | 0,069 |
| HS-OPS | Operasi TI, monitoring & troubleshooting | 4 | 0,069 |
| HS-SDLC | SDLC, CI/CD & Version Control | 4 | 0,069 |
| HS-SUP | Pelatihan & dukungan pengguna | 4 | 0,069 |
| HS-TST | Testing & Debugging | 4 | 0,069 |
| HS-WEB | Pengembangan Web & API | 3 | 0,052 |
| HS-INF | Server, OS, storage & virtualisasi | 2 | 0,034 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 2 | 0,034 |
| HS-SEC | Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening) | 2 | 0,034 |

**Technical Consultant — Soft skill (ΣF = 13)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-EAL | Empathy and active listening | 3 | 0,231 |
| SS-ANL | Analytical thinking | 2 | 0,154 |
| SS-DAD | Dependability and attention to detail | 2 | 0,154 |
| SS-RFA | Resilience, flexibility and agility | 2 | 0,154 |
| SS-CLL | Curiosity and lifelong learning | 1 | 0,077 |
| SS-CRE | Creative thinking | 1 | 0,077 |
| SS-MSA | Motivation and self-awareness | 1 | 0,077 |
| SS-X-KOM | Komunikasi | 1 | 0,077 |

**SCM/Logistic Officer — Hard skill (ΣF = 15)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| HS-SCM | Logistik, gudang & supply chain | 6 | 0,400 |
| HS-DAT | Analisis Data | 4 | 0,267 |
| HS-PRC | Analisis, pemetaan & perbaikan proses bisnis | 4 | 0,267 |
| HS-ERP | Sistem enterprise: implementasi & konfigurasi ERP/CRM/WMS | 1 | 0,067 |

**SCM/Logistic Officer — Soft skill (ΣF = 14)**

| Kode | Kompetensi | F | w |
| --- | --- | --- | --- |
| SS-ANL | Analytical thinking | 2 | 0,143 |
| SS-CRE | Creative thinking | 2 | 0,143 |
| SS-EAL | Empathy and active listening | 2 | 0,143 |
| SS-RFA | Resilience, flexibility and agility | 2 | 0,143 |
| SS-CLL | Curiosity and lifelong learning | 1 | 0,071 |
| SS-DAD | Dependability and attention to detail | 1 | 0,071 |
| SS-LSI | Leadership and social influence | 1 | 0,071 |
| SS-MSA | Motivation and self-awareness | 1 | 0,071 |
| SS-RMO | Resource management and operations | 1 | 0,071 |
| SS-X-KOM | Komunikasi | 1 | 0,071 |

---

## 9. Kategori kegiatan dan parameter perhitungan

### 9.1 Kategori kegiatan non-akademik

Satu kegiatan dilampiri satu dokumen bukti dan diberi tag maksimal 3 hard skill (1 utama + 2 pendukung) dan 3 soft skill (1 utama + 2 pendukung). Skor maksimal 5–4–3–2–1 mengikuti metode Rank Sum dari urutan kategori (Stillwell, Seaver & Edwards, 1981). Batas per kompetensi bernilai dua kali skor maksimal.

| Urutan | Kode | Kategori | Skor maks | Batas per kompetensi | Rubrik skor |
| --- | --- | --- | --- | --- | --- |
| 1 | MAGANG | Magang | 5 | 10 | 5 = ≥ 3 bulan dan relevan; 4 = < 3 bulan dan relevan; 2 = tidak relevan |
| 2 | SERTIFIKAT | Sertifikasi | 4 | 8 | 4 = profesional (mis. AWS SAA, CISA, ISTQB CTFL); 3 = fundamental (mis. AWS CCP); 2 = sertifikat course |
| 3 | LOMBA | Lomba | 3 | 6 | 3 = juara nasional/internasional; 2 = juara regional atau finalis nasional; 1 = peserta |
| 4 | PELATIHAN | Pelatihan/bootcamp | 2 | 4 | 2 = ≥ 40 jam dengan proyek/ujian; 1 = < 40 jam |
| 5 | SEMINAR | Seminar/webinar | 1 | 2 | 1 = 1 per kegiatan |

Kegiatan dianggap **relevan** bila minimal satu tag hard skill-nya disetujui Prodi. Kegiatan yang tidak relevan hanya boleh diberi tag soft skill. Untuk magang, skornya 2; untuk lomba, skornya mengikuti rubrik.

### 9.2 Parameter perhitungan

| Parameter | Nilai | Keterangan |
| --- | --- | --- |
| α (porsi akademik dalam S_k) | 0,6 | Porsi kegiatan = 0,4; mengikuti β |
| β (porsi hard skill dalam V) | 0,6 | Porsi soft skill = 0,4; disahkan Kaprodi |
| Ambang kelayakan | 0,5 | Layak bila V ≥ 0,5; disahkan Kaprodi |
| Ambang status Kuat | 0,75 | S_k ≥ 0,75 |
| Ambang status Terpenuhi | 0,5 | S_k ≥ 0,5 |
| T (pembagi N_k) | 10 | Batas kategori MAGANG |
| f_tag utama / pendukung | 1,0 / 0,5 | Faktor tag kegiatan |
| f_m utama / pendukung / soft | 1,0 / 0,5 / 0,5 | Faktor pemetaan MK |
| Gap prioritas ditampilkan | 3 hard + 3 soft | Hanya kompetensi berstatus belum terpenuhi |

β dan ambang kelayakan telah dikonfirmasi bersama Kaprodi S1 Sistem Informasi selaku problem owner. Semua nilai disimpan di tabel parameter_perhitungan (satu baris aktif).

---

## 10. Catatan data dan batasan tahap 1

### 10.1 Karakteristik data lowongan

| No | Catatan | Keterangan |
| --- | --- | --- |
| 1 | Jumlah sampel | 3 lowongan per job role, sehingga sebagian kompetensi hanya muncul di 1 dari 3 lowongan |
| 2 | Level lowongan | Semua lowongan early career atau menerima fresh graduate. Beberapa tetap mencantumkan pengalaman: KPEI min. 2 tahun, StarHub min. 2 tahun (label Junior), PayNet 1–2 tahun, Darmawan min. 1 tahun, ASTRO 1–3 tahun, ParagonCorp 3–5 tahun |
| 3 | Status lowongan | Sebagian lowongan sudah ditutup. Isinya tetap dipakai sebagai profil kompetensi |
| 4 | Jenis sumber | Situs karier resmi (24), platform rekrutmen yang diposting perusahaan (12), dan agregator (9) |
| 5 | Soft skill SAG/EIM/ERP | Semua bernilai 1 karena ringkasan lowongan tidak menandai soft skill wajib. Di EISD/EDM, soft skill di kualifikasi wajib bernilai 2 |
| 6 | Software Engineer | Dihitung dari 3 lowongan (Amazon, Microsoft, NVIDIA); lowongan Google tidak dipakai |

### 10.2 Batasan tahap 1

| # | Batasan | Dampak | Penanganan |
| --- | --- | --- | --- |
| B-1 | Hanya 20 MK wajib peminatan yang dipetakan | 9 kompetensi tanpa MK (Bagian 7.1) | Aturan S_k = N_k. Tahap 2: tambah MK kandidat (Design Thinking, Perancangan Interaksi, Komputasi Awan, Pengujian dan Implementasi Sistem, Manajemen Proyek SI, Integrasi Aplikasi Enterprise, Manajemen Data Enterprise, Kecerdasan Artifisial dan Penerapannya) |
| B-2 | PSI dan HR tidak punya hard skill utama | Nilai kedua MK hanya mengisi hard skill pendukung dan soft skill | Tahap 2: pertimbangkan kode kompetensi SDM/HR |
| B-3 | 3 lowongan per job role | Banyak kompetensi hanya muncul di 1 dari 3 lowongan | Tahap 2: target 5 lowongan per job role |
| B-4 | Semua peminatan dikode rinci (responsibilities ikut dihitung W); ΣF hard 15–59 | Bobot tiap kompetensi lebih kecil dan lebih merata, sehingga mahasiswa perlu menutup lebih banyak kompetensi untuk V yang sama | Aturan sama di kelima peminatan sehingga bobot sebanding; Σw = 1 per job role sehingga V tetap 0–1 |
| B-5 | Semua soft skill SAG/EIM/ERP bernilai 1 | Soft skill wajib tidak dibedakan | Tahap 2: tandai soft skill wajib |
| B-6 | Lowongan adalah potret pada tanggal pengambilan; sebagian ditutup atau hanya terdokumentasi lewat agregator | Teks agregator bisa sudah diringkas | Semua lowongan punya link sumber; link resmi dicantumkan bila ada |
| B-7 | α = 0,6 ditetapkan dari pertimbangan (mengikuti β), bukan kalibrasi data | Belum diketahui apakah 0,6 paling akurat | Uji sensitivitas α = 0,5 / 0,6 / 0,7 di laporan; kalibrasi di tahap 2 |
| B-8 | Pemetaan MK ke kompetensi disusun dari analisis, bukan uji empiris | Kekuatan hubungan MK–kompetensi belum diukur | Tahap 2: bandingkan A_k dengan asesmen atau penilaian dosen |
| B-9 | Responsibilities EISD/EDM dibaca ulang Desember 2026; 4 lowongan dari salinan; IBM Associate Data Engineer hanya terbaca sebagian | Isi bisa sedikit berbeda dari versi November | Kualifikasi sudah dicocokkan dan identik; sumber salinan di Lampiran B |

---

## Lampiran A. Pengodean per lowongan

Kolom hard skill memisahkan W (nilai 2) dan N (nilai 1). Kolom soft skill memisahkan nilai 2 (soft skill di kualifikasi wajib, hanya EISD/EDM) dan nilai 1 (N atau T). F di Bagian 8 adalah jumlah nilai ini dari ketiga lowongan.


### A.1 EISD

| No | Job role | Perusahaan · posisi | Diambil | Hard W (×2) | Hard N (×1) | Soft 2 | Soft 1 | Link sumber |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | Software Engineer | Amazon · Software Development Engineer – 2026 (10477396) | 17 Jul 2026 | HS-AI, HS-ALG, HS-CLD, HS-DOC, HS-OPS, HS-PRG, HS-SDLC, HS-SDS | HS-DB | – | SS-ANL, SS-CLL, SS-DAD, SS-EAL, SS-RFA, SS-X-KOM | https://www.amazon.jobs/en/jobs/10477396/software-development-engineer-2026 |
| 2 | Software Engineer | Microsoft · Software Engineer IC2 (200065582) | 17 Nov 2026 | HS-AI, HS-CLD, HS-PRG, HS-SDLC, HS-SDS | HS-DB, HS-TST | – | SS-ANL, SS-CLL, SS-EAL, SS-LSI, SS-RFA | https://apply.careers.microsoft.com/careers/job/1970393557053863 |
| 3 | Software Engineer | NVIDIA · 2027 New College Graduate: Software Engineering (JR2024111) | 21 Agu 2026 | HS-AI, HS-CLD, HS-DB, HS-IAC, HS-INF, HS-PRG, HS-SDLC, HS-SDS, HS-TST, HS-WEB | – | – | SS-CRE | https://nvidia.wd5.myworkdayjobs.com/NVIDIAExternalCareerSite/job/China-Shanghai/NVIDIA-2027-New-College-Graduate--Software-Engineering---China_JR2024111 |
| 4 | IT Project Manager | Amazon · Technical Program Manager, AWS Availability (10610553) | 24 Nov 2026 | HS-DAT, HS-DOC, HS-PM, HS-PRC, HS-REQ, HS-VIS | – | – | SS-ANL, SS-EAL, SS-LSI, SS-X-KOM | https://www.amazon.jobs/en/jobs/10610553/technical-program-manager-aws-availability-product-team |
| 5 | IT Project Manager | IBM · Associate Project Manager (Fresh Graduates) | 24 Nov 2026 | HS-PM | HS-PRC, HS-SDLC | SS-EAL, SS-X-KOM | SS-DAD, SS-LSI | https://careers.ibm.com/en_US/careers/JobDetail?jobId=139997 |
| 6 | IT Project Manager | Google · Technical Program Manager | 24 Nov 2026 | HS-AI, HS-DAT, HS-DB, HS-ETL, HS-PM, HS-PRG, HS-REQ, HS-TST | – | – | SS-ANL, SS-EAL, SS-LSI, SS-X-KOM | https://www.google.com/about/careers/applications/jobs/results/72984291536970438-technical-program-manager |
| 7 | Product Designer | Amazon · Product Designer, AWS Search/Security/Observability (10591520) | 24 Nov 2026 | HS-AI, HS-PRT, HS-REQ, HS-UXD | – | – | SS-DAD, SS-EAL, SS-RFA | https://www.amazon.jobs/en/jobs/10591520/product-designer-aws-search-security-observability-governance |
| 8 | Product Designer | IBM · Associate Designer – UX Design (Fresh Graduates) (140004) | 24 Nov 2026 | HS-REQ, HS-UXD | – | SS-EAL | SS-ANL, SS-CRE, SS-LSI | https://careers.ibm.com/en_US/careers/JobDetail?jobId=140004 |
| 9 | Product Designer | Databricks · Product Design New Grad | 24 Nov 2026 | HS-AI, HS-DB, HS-PM, HS-PRT, HS-UXD | – | SS-ANL, SS-CLL, SS-EAL, SS-RFA, SS-X-KOM | SS-DAD | https://databricks.com/company/careers/open-positions/job?gh_jid=8843577002 |

### A.2 EDM

| No | Job role | Perusahaan · posisi | Diambil | Hard W (×2) | Hard N (×1) | Soft 2 | Soft 1 | Link sumber |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | Data Analyst | Amazon · Data Analyst, RSX (10545209) | 24 Nov 2026 | HS-DAT, HS-DB, HS-PM | HS-PRC, HS-REQ, HS-VIS | SS-EAL | SS-ANL, SS-LSI, SS-X-KOM | https://www.amazon.jobs/en/jobs/10545209/data-analyst-rsx |
| 2 | Data Analyst | IBM · Global Mobility Data & Reporting Analyst (135558) | 24 Nov 2026 | HS-DAT, HS-PRC, HS-VIS | HS-AI | SS-ANL, SS-CLL, SS-DAD, SS-X-KOM | SS-CRE, SS-EAL | https://careers.ibm.com/en_US/careers/JobDetail?jobId=135558 |
| 3 | Data Analyst | Google · Marketing Data Analyst, Global Partnerships | 24 Nov 2026 | HS-DAT, HS-DB, HS-ETL, HS-PRC, HS-STAT, HS-VIS | HS-AI, HS-BIG, HS-DMOD, HS-REQ | – | SS-ANL, SS-EAL, SS-X-KOM | https://www.google.com/about/careers/applications/jobs/results/124508669134938822-marketing-data-analyst-global-partnerships |
| 4 | Data Architect | Amazon · Associate Solutions Architect, APJ ECT SA PACE (10602203) | 24 Nov 2026 | HS-ARC, HS-CLD, HS-INF, HS-PRG | HS-AI | – | SS-CLL, SS-EAL, SS-LSI, SS-X-KOM | https://www.amazon.jobs/en/jobs/10602203/associate-solutions-architect-apj-ect-sa-pace |
| 5 | Data Architect | Microsoft · Cloud Solution Architect – Entry Level (200066476) | 24 Nov 2026 | HS-AI, HS-ARC, HS-CLD, HS-PRC | – | SS-DAD, SS-EAL, SS-X-KOM | SS-CLL | https://apply.careers.microsoft.com/careers/job/1970393557070101 |
| 6 | Data Architect | Google · Cloud Engineer, Data and AI | 24 Nov 2026 | HS-AI, HS-ARC, HS-BIG, HS-CLD, HS-ETL, HS-INT, HS-OPS, HS-PRG | HS-DAT, HS-DMOD, HS-STAT, HS-VIS | – | SS-ANL, SS-EAL, SS-LSI, SS-X-KOM | https://www.google.com/about/careers/applications/jobs/results/108715629858431686-cloud-engineer-data-and-ai |
| 7 | Data Engineer | Amazon · Data Engineer I, Intelligent Talent Acquisition (10608813) | 24 Nov 2026 | HS-ARC, HS-BIG, HS-CLD, HS-DB, HS-DMOD, HS-DOC, HS-ETL, HS-PRC, HS-PRG, HS-REQ | – | – | SS-CRE, SS-DAD, SS-EAL | https://www.amazon.jobs/en/jobs/10608813/data-engineer-i-intelligent-talent-acquisition-ita-data |
| 8 | Data Engineer | IBM · Associate Data Engineer 2027 – AI & Data Analytics (128608) | 24 Nov 2026 | HS-BIG, HS-CLD, HS-ETL, HS-PRG, HS-STAT | HS-AI, HS-SDLC | SS-ANL, SS-EAL, SS-RFA, SS-X-KOM | SS-CLL, SS-DAD | https://careers.ibm.com/en_US/careers/JobDetail?jobId=128608 |
| 9 | Data Engineer | Google · Data Engineer | 24 Nov 2026 | HS-AI, HS-ARC, HS-BIG, HS-CLD, HS-DAT, HS-DMOD, HS-ETL, HS-INT, HS-PRC, HS-PRG, HS-REQ, HS-TST, HS-VIS | HS-DB | – | SS-ANL, SS-CRE, SS-DAD, SS-EAL | https://www.google.com/about/careers/applications/jobs/results/96475915810153158-data-engineer |

### A.3 SAG

| No | Job role | Perusahaan · posisi | Diambil | Hard W (×2) | Hard N (×1) | Soft 2 | Soft 1 | Link sumber |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | IT Governance | KPMG Singapore · Consulting, Technology Risk – Graduate Associate 2027 | 10 Des 2026 | HS-AUD, HS-DAT, HS-GOV, HS-RSK, HS-SEC | – | – | SS-ANL, SS-CRE, SS-DAD, SS-MSA, SS-RFA, SS-X-KOM | Resmi: https://careers.kpmg.com.sg/job/Consulting,-Technology-Risk-Graduate-Associate-2027/58748244/ · sumber v1.2 (workopia): https://workopia.io/jobs/a4de90b784a0cb723816ea7b0f2d86dd |
| 2 | IT Governance | KPEI · Staf Perencanaan, Tata Kelola & Arsitektur TI – Tata Kelola dan Perencanaan Strategis TI | 10 Des 2026 | HS-CMP, HS-DOC, HS-EA, HS-GOV, HS-PM | – | – | SS-DAD, SS-EAL, SS-SVC, SS-X-KOM | https://www.kalibrr.com/id-ID/c/kliring-penjaminan-efek-indonesia/jobs/271863/staf-perencanaan-tata-kelola-dan-arsitektur-teknologi-informasi-tata-kelola-dan-perencanaan-strategis-ti-5 |
| 3 | IT Governance | PwC Indonesia · IT Governance Associate FY27 (Assurance) | 24 Nov 2026 | HS-ACC, HS-AUD, HS-CMP, HS-PRC | HS-AI, HS-DAT, HS-DMOD, HS-ETL, HS-SEC, HS-VIS | – | SS-CLL, SS-EAL, SS-LSI, SS-MSA, SS-RFA, SS-SVC, SS-X-KOM | https://id.indeed.com/q-it-governance-lowongan.html (job post "IT Governance Associate FY27 – PwC, Jakarta") |
| 4 | Enterprise Architect | IDX · IT Strategy and Enterprise Architecture Officer | 19 Nov 2026 | HS-ARC, HS-CMP, HS-DOC, HS-EA, HS-GOV, HS-PM, HS-RSK, HS-TST | – | – | SS-ANL, SS-CLL, SS-EAL, SS-LSI, SS-MSA, SS-RMO, SS-SVC, SS-X-KOM | https://www.linkedin.com/jobs/view/4473029115/ · Kalibrr: https://www.kalibrr.com/id-ID/c/indonesia-stock-exchange/jobs/272933/it-strategy-and-enterprise-architecture-officer |
| 5 | Enterprise Architect | KPEI · Staf Perencanaan, Tata Kelola & Arsitektur TI – Arsitektur Infrastruktur | 10 Des 2026 | HS-ARC, HS-DOC, HS-EA, HS-GOV, HS-INF, HS-NET, HS-PM, HS-SEC | – | – | SS-DAD, SS-EAL, SS-SVC, SS-X-KOM | https://www.kalibrr.com/id-ID/c/kliring-penjaminan-efek-indonesia/jobs/270243/staf-perencanaan-tata-kelola-dan-arsitektur-teknologi-informasi-arsitektur-infratruktur-2 |
| 6 | Enterprise Architect | Adobe · 2027 University Graduate – Enterprise Architecture Analyst | 21 Nov 2026 | HS-AI, HS-ARC, HS-CLD, HS-CMP, HS-EA, HS-REQ, HS-SDLC, HS-SEC | – | – | SS-ANL, SS-CLL, SS-EAL, SS-SVC, SS-SYS, SS-X-KOM | https://www.choppingblock.ai/jobs/2027-university-graduate-enterprise-architecture-analyst-at-adobe-2549362 · alt: https://www.tryapt.ai/jobs/2027-university-graduate-enterprise-architecture-analyst-adobe-c42949ea2e25176e17b057a5 |
| 7 | IT Auditor | KPMG Singapore · Audit – Technology Assurance, Graduate Associate 2027 | 10 Des 2026 | HS-AUD, HS-DAT, HS-DB, HS-DOC, HS-PRC, HS-PRG, HS-RSK, HS-VIS | HS-ERP, HS-PM | – | SS-ANL, SS-CLL, SS-CRE, SS-DAD, SS-EAL, SS-LSI, SS-RFA, SS-SVC, SS-X-KOM | https://careers.kpmg.com.sg/job/Audit-Technology-Assurance-Graduate-Associate-2027/59012244/ |
| 8 | IT Auditor | Deloitte UK · Graduate – IT Audit (Autumn 2027) | 24 Nov 2026 | HS-AUD, HS-DOC, HS-PRC, HS-RSK | HS-ACC, HS-AI, HS-CLD, HS-NET, HS-SEC | – | SS-ANL, SS-CLL, SS-EAL, SS-LSI, SS-RFA, SS-X-KOM | https://www.gradcracker.com/hub/301/deloitte/graduate-job/88442/graduate-it-audit · alt: https://targetjobs.co.uk/jobs/it-audit-full-time-graduate-london-258791 |
| 9 | IT Auditor | EY Indonesia · Technology Risk – Associate (Req 1736439) | 10 Des 2026 | HS-AUD, HS-RSK | HS-ACC, HS-AI, HS-DB, HS-ERP, HS-PRC, HS-PRG, HS-SEC, HS-VIS | – | SS-ANL, SS-CLL, SS-CRE, SS-DAD, SS-EAL, SS-MSA, SS-RFA, SS-X-KOM | https://careers.ey.com/ey/job/Jakarta-Technology-Risk-Associate-12190/1427345133/ |

### A.4 EIM

| No | Job role | Perusahaan · posisi | Diambil | Hard W (×2) | Hard N (×1) | Soft 2 | Soft 1 | Link sumber |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | Network Engineer | StarHub Singapore · Network Engineer | 24 Nov 2026 | HS-DOC, HS-NET, HS-OPS, HS-SEC, HS-SUP | HS-INF | – | SS-ANL, SS-DAD, SS-RFA, SS-SVC | https://freehire.me/jobs/network-engineer-starhub-npni4uv5 |
| 2 | Network Engineer | PayNet (Malaysia) · Junior Network Engineer | 10 Des 2026 | HS-CMP, HS-DOC, HS-NET, HS-OPS, HS-RSK, HS-SEC, HS-SUP | – | – | SS-CLL, SS-EAL, SS-X-KOM | https://boards.briohr.com/paymentnetworkmalaysia-09th2g82lu/details/682d65d42cbae60008e953ac |
| 3 | Network Engineer | Google · Network Implementation Engineer, University Graduate (Bengaluru) | 10 Des 2026 | HS-NET, HS-OPS | HS-SEC | – | SS-EAL, SS-X-KOM | Resmi: https://www.google.com/about/careers/applications/jobs/results/100931744395338438-network-implementation-engineer/ · sumber v1.2 (Jobsii): https://jobsii.com/job/graduate-network-engineer-bengaluru-google/ |
| 4 | Cybersecurity Engineer | Siemens Mobility · Cyber Security Engineer Graduate (CIS Rail Infrastructure) | 10 Des 2026 | HS-PM, HS-SDLC, HS-SEC | HS-ARC | – | SS-ANL, SS-CLL, SS-CRE, SS-LSI, SS-MSA, SS-X-KOM | https://www.gradcracker.com/hub/57/siemens/graduate-job/88093/cyber-security-engineer-graduate · alt: https://targetjobs.co.uk/jobs/cyber-security-engineer-graduate-259757 |
| 5 | Cybersecurity Engineer | Mitramas Infosys Global · Cyber Security Engineer | 24 Nov 2026 | HS-AUD, HS-CMP, HS-DOC, HS-GOV, HS-IR, HS-NET, HS-RSK, HS-SEC | – | – | SS-ANL, SS-DAD, SS-EAL, SS-RFA, SS-TCH, SS-X-KOM | https://dealls.com/loker/cyber-security-engineer-9~mitramas-infosys-global |
| 6 | Cybersecurity Engineer | CSIT Singapore · Cyber Security Software Engineer | 24 Nov 2026 | HS-IR, HS-PRG, HS-SDS, HS-SEC | – | – | SS-ANL, SS-CLL, SS-CRE, SS-EAL | https://jobs.lever.co/csit/193d5fa3-2943-44db-bd04-913f0f9be3fd |
| 7 | Cloud Computing Engineer | PT Darmawan Aryansyah Teknologi · Junior Cloud Engineer | 7 Des 2026 | HS-CLD, HS-IAC, HS-INF, HS-OPS, HS-SDLC, HS-SEC | – | – | SS-ANL, SS-DAD, SS-EAL, SS-RFA | https://freehire.me/jobs/junior-cloud-engineer-pt-darmawan-aryansyah-teknologi-go2zogkj |
| 8 | Cloud Computing Engineer | SCG Indonesia · Cloud Engineer | 25 Nov 2026 | HS-CLD, HS-DOC, HS-INF, HS-INT, HS-OPS, HS-PRG, HS-SEC, HS-SUP | – | – | SS-CLL, SS-DAD, SS-SVC | https://www.linkedin.com/jobs/view/4299309814/ |
| 9 | Cloud Computing Engineer | The Big Rich Group · Junior Cloud Engineer | 25 Nov 2026 | HS-CLD, HS-DOC, HS-OPS, HS-SEC | – | – | SS-ANL, SS-CLL, SS-EAL, SS-MSA, SS-X-KOM | https://freehire.me/jobs/junior-cloud-engineer-the-big-rich-group-ivmthnai |

### A.5 ERP

| No | Job role | Perusahaan · posisi | Diambil | Hard W (×2) | Hard N (×1) | Soft 2 | Soft 1 | Link sumber |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | Functional Consultant | Ukirama · Junior ERP Consultant | 2 Nov 2026 | HS-DOC, HS-ERP, HS-OPS, HS-PRC, HS-REQ, HS-SUP | HS-ACC, HS-INF, HS-PM | – | SS-ANL, SS-CLL, SS-DAD, SS-EAL, SS-MSA, SS-RFA, SS-SVC, SS-X-KOM | https://careers.ukirama.com/jobs/7620034-junior-erp-consultant · Dealls: https://dealls.com/en/loker/junior-erp-consultant~ukirama |
| 2 | Functional Consultant | PT Metrodata Electronics Tbk · Functional Consultant | 11 Des 2026 | HS-DOC, HS-ERP, HS-PRC, HS-REQ, HS-SUP, HS-TST | – | – | SS-CLL, SS-CRE, SS-DAD, SS-EAL, SS-MSA | https://www.lokerblog.com/2026/11/lowongan-kerja-terbaru-pt-metrodata.html |
| 3 | Functional Consultant | Noraa & Co. (klien: firma konsultan TI Singapura) · ERP Consultant — Entry Level / Fresh Graduate | 11 Des 2026 | HS-DOC, HS-ERP, HS-PRC, HS-REQ, HS-SUP, HS-TST | HS-ACC, HS-PM, HS-SCM | – | SS-ANL, SS-CLL, SS-EAL, SS-LSI, SS-X-KOM | https://www.careers-page.com/noraaco/job/Y6843V3V |
| 4 | Technical Consultant | PT Metrodata Electronics Tbk · Technical Consultant CRM | 20 Nov 2026 | HS-DOC, HS-ERP, HS-INT, HS-OPS, HS-PRC, HS-PRG, HS-REQ, HS-SUP, HS-TST | HS-DB, HS-WEB | – | SS-ANL, SS-CLL, SS-DAD, SS-EAL, SS-RFA, SS-X-KOM | https://www.kalibrr.com/c/metrodata/jobs/275426/technical-consultant-crm |
| 5 | Technical Consultant | PT SME Solution · ERP Technical Consultant (TC-JKT/SBY/SMG) | 10 Des 2026 | HS-DB, HS-DOC, HS-ERP, HS-INT, HS-OPS, HS-PRG, HS-REQ, HS-SDLC, HS-SUP, HS-TST | HS-WEB | – | SS-ANL, SS-CRE, SS-DAD, SS-EAL, SS-MSA, SS-RFA | https://pusatkarir.trisakti.ac.id/lowongan/read/1937/index.html |
| 6 | Technical Consultant | Akuntplus · Odoo Developer | 11 Des 2026 | HS-DB, HS-DOC, HS-ERP, HS-INF, HS-PRG, HS-REQ, HS-SDLC, HS-SEC | HS-WEB | – | SS-EAL | https://dealls.com/loker/odoo-developer-1~akuntplus |
| 7 | SCM/Logistic Officer | WINGS Group · Supply Chain Management Officer (Req 2784) | 11 Des 2026 | HS-DAT, HS-SCM | – | – | SS-ANL, SS-RFA | https://www.wingscareer.com/job/Supply-Chain-Management-Officer/2784-en_GB |
| 8 | SCM/Logistic Officer | ASTRO · Dry Fulfillment Excellence Associate | 11 Des 2026 | HS-PRC, HS-SCM | – | – | SS-CLL, SS-CRE, SS-EAL, SS-MSA, SS-RFA | https://dealls.com/loker/dry-fulfillment-excellence-associate~astro |
| 9 | SCM/Logistic Officer | ParagonCorp · Logistic Operation | 2 Nov 2026 | HS-DAT, HS-PRC, HS-SCM | HS-ERP | – | SS-ANL, SS-CRE, SS-DAD, SS-EAL, SS-LSI, SS-RMO, SS-X-KOM | https://www.linkedin.com/jobs/view/4484640461/ |

Catatan: EISD/EDM "Diambil" adalah tanggal cek link (24 Nov 2026). Responsibilities-nya dibaca ulang 13–15 Des 2026.

---

## Lampiran B. Sumber data

### B.1 Dokumen sumber

| No | Dokumen | Isi |
| --- | --- | --- |
| 1 | Data Lowongan & Perhitungan Bobot EISD dan EDM | Lowongan dan kualifikasi EISD/EDM |
| 2 | System Design Documentation 4, 6, 7 | Ringkasan lowongan ERP, EIM, SAG |
| 3 | Kode_HS_dan_SS | Daftar kode kompetensi master |
| 4 | Prototype Capstone – Sistem Talent Management SI (Figma) | Peminatan, job role, MK wajib, kategori kegiatan |
| 5 | Kurikulum S1 SI 2024 | Kode MK dan SKS |

### B.2 Lowongan pengganti, terverifikasi, dan sumber salinan

| No | Peminatan | Lowongan | Status | Sumber |
| --- | --- | --- | --- | --- |
| 1 | SAG | KPMG SG · Consulting, Technology Risk GA 2027 (IT Governance) | Pengganti OCBC | careers.kpmg.com.sg; workopia.io |
| 2 | SAG | KPEI · Tata Kelola dan Perencanaan Strategis TI (IT Governance) | Pengganti Monee | Kalibrr |
| 3 | SAG | IDX · IT Strategy and Enterprise Architecture Officer | Diverifikasi (CNBC Indonesia, 8 Des 2026) | LinkedIn; Kalibrr |
| 4 | SAG | KPEI · Arsitektur Infrastruktur (Enterprise Architect) | Pengganti Accenture | Kalibrr |
| 5 | SAG | KPMG SG · Audit – Technology Assurance GA 2027 (IT Auditor) | Dikode ulang dari situs resmi | careers.kpmg.com.sg |
| 6 | SAG | EY Indonesia · Technology Risk – Associate (IT Auditor) | Pengganti KPMG Germany | careers.ey.com |
| 7 | EIM | PayNet · Junior Network Engineer | Pengganti CTI Group | BrioHR (halaman PayNet); Prosple |
| 8 | EIM | Google · Network Implementation Engineer, University Graduate | Pengganti OpenAI | Google Careers; Jobsii |
| 9 | EIM | Siemens Mobility · Cyber Security Engineer Graduate | Diverifikasi | Gradcracker; freehire.me |
| 10 | EIM | CSIT · Cyber Security Software Engineer | Diverifikasi | jobs.lever.co |
| 10a | EIM | StarHub · Network Engineer | Sumber agregator (posting asli di SAP SuccessFactors StarHub; min. 2 tahun, Junior) | freehire.me |
| 11 | EIM | PT Darmawan Aryansyah Teknologi · Junior Cloud Engineer | Sumber agregator | freehire.me |
| 12 | EIM | The Big Rich Group · Junior Cloud Engineer | Sumber agregator | freehire.me |
| 13 | ERP | Ukirama · Junior ERP Consultant | Diverifikasi | careers.ukirama.com; Dealls |
| 14 | ERP | PT Metrodata · Functional Consultant | Pengganti EY Functional Consultant | Lokerblog, Nov 2026 |
| 15 | ERP | Noraa & Co. · ERP Consultant – Entry Level | Pengganti Astra Odoo Functional – GSI | careers-page.com |
| 16 | ERP | PT Metrodata · Technical Consultant (CRM) | Diverifikasi | Kalibrr |
| 17 | ERP | PT SME Solution · ERP Technical Consultant | Pengganti EY Technical Consultant | Pusat Karier Trisakti (karirpt.net tidak ditemukan) |
| 18 | ERP | Akuntplus · Odoo Developer | Pengganti Unit4 Technical Consultant | Dealls |
| 19 | ERP | WINGS Group · Supply Chain Management Officer | Pengganti SCG SCM/Logistic Officer | wingscareer.com |
| 20 | ERP | ASTRO · Dry Fulfillment Excellence Associate | Pengganti Global Service Indonesia | Dealls |
| 21 | ERP | ParagonCorp · Logistic Operation | Diverifikasi | LinkedIn; foundit.id |
| 22 | EISD | IBM · Associate Project Manager (Fresh Graduates) | Salinan (halaman IBM ditutup) | monster.co.th/job/associate-project-manager-ibm-thailand-63646336 |
| 23 | EDM | Google · Cloud Engineer, Data and AI | Salinan (link utama "Job not found") | google.com/…/108715629858431686-cloud-engineer-data-and-ai?page=148 |
| 24 | EDM | Amazon · Data Engineer I, ITA – Data | Salinan (dihapus dari amazon.jobs, ditutup 28 Nov 2026) | freehire.me/jobs/data-engineer-i-intelligent-talent-acquisition-ita-data-amazon-zxw35r4x |
| 25 | EDM | IBM · Associate Data Engineer 2027 | Salinan parsial (halaman IBM dan Dice dihapus) | dice.com/job-detail/0ebab78e-86de-4d06-a0a1-83965b5e0ac2 |

---

## Referensi

- Stillwell, W. G., Seaver, D. A., & Edwards, W. (1981). A comparison of weight approximation techniques in multiattribute utility decision making. *Organizational Behavior and Human Performance, 28*(1), 62–77.
- Telkom University. *Perwalian Mahasiswa Baru Angkatan 2016* (indeks nilai dan cara menghitung IP/IPK). https://tambunan.staff.telkomuniversity.ac.id/files/2016/08/Perwalian-Mahasiswa-Baru-Angkatan-2016.pdf

## Riwayat revisi

| Versi | Tanggal | Perubahan | Oleh |
| --- | --- | --- | --- |
| 1.0 | 10 Des 2026 | Dokumen resmi pertama | Fadia |
| 1.1 | 11 Des 2026 | β = 0,6 dan ambang 0,5 ditetapkan bersama Kaprodi; 6 lowongan ERP diganti dan 3 diverifikasi | Fadia |
| 1.2 | 11 Des 2026 | Nama peminatan ERP; skor maksimal, batas, dan rubrik kategori kegiatan | Fadia |
| 1.3 | 15 Des 2026 | Dokumen digabung menjadi satu acuan: rumus A_k/N_k/S_k/status/skor peminatan; α = 0,6; aturan sifat diseragamkan dan EISD/EDM dikode ulang; koreksi EDM (Office, minat) dan PayNet HS-INF; definisi HS-INF/HS-PRC; pemetaan 20 MK ke kompetensi; link sumber 45 lowongan; batasan B-1–B-9 | Fadia |
