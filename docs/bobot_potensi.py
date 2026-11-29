"""
Konstanta bobot PotenSI (hardcode).

Sumber: "Master Data PotenSI — Kompetensi & Bobot Job Role Seluruh Peminatan"
(29 Nov 2026). Isinya sama dengan master_data_potensi.sql:
  - key job role = job_profile.id_job_profile (1–15)
  - kode kompetensi = kompetensi.kode_kompetensi
  - key kategori = kategori_kegiatan.kode_kategori

Yang di-hardcode adalah frekuensi F (bilangan bulat, persis dari dokumen).
Bobot w dihitung dari F: w_k = F_k / ΣF, terpisah untuk HARD_SKILL dan SOFT_SKILL.
Komentar "w" di tiap baris adalah nilai di dokumen (3 desimal) untuk dicocokkan.

Rumus:
    n_m     = nilai_angka / 100 (atau KONVERSI_INDEKS[indeks]); sudah_diambil = 0 → n_m = 0
    S_MK_k  = Σ_m (b_mk · n_m) / Σ_m b_mk     (m = MK di pengajuan yang dipetakan ke k)
    S_k     = PORSI_AKADEMIK · S_MK_k + (1 − PORSI_AKADEMIK) · N_k   (ada MK untuk k)
    S_k     = N_k                                                     (tidak ada MK untuk k)
    terpenuhi jika S_k ≥ AMBANG_TERPENUHI
    V_hard = Σ w_k · S_k        (k ∈ hard skill job role)
    V_soft = Σ w_k · S_k        (k ∈ soft skill job role)
    V      = BETA · V_hard + (1 − BETA) · V_soft
    gap_k  = w_k · (1 − S_k)
    layak  jika V ≥ AMBANG_KELAYAKAN
    skor_peminatan = rata-rata V dari 3 job role di peminatan itu
Skor kegiatan per kompetensi:
    Σskor_k = Σ per kategori  min(Σ skor kegiatan kategori itu yang ditag k, batas)
    N_k     = min(Σskor_k / PEMBAGI_SKOR_KEGIATAN, 1)

Saat aplikasi berjalan, BETA dan AMBANG_KELAYAKAN diambil dari baris
parameter_perhitungan yang is_active = 1, dan id_parameter-nya disimpan di
profil_talenta. Nilai di file ini sama dengan baris awal tabel tersebut.

JANGAN mengubah angka di file ini tanpa memperbarui dokumen master data.
"""

# ---------------------------------------------------------------------------
# Parameter perhitungan
# ---------------------------------------------------------------------------
# BETA = 0,6
#   Porsi hard skill pada 19 lowongan entry-level EISD/EDM:
#   ΣF HS / (ΣF HS + ΣF SS) = 143 / 245 = 0,584 (median per job role 0,598).
#   Sejalan dengan core:secondary factor 60:40 pada Profile Matching (Kusrini, 2007).
#   SAG/EIM/ERP (0,63–0,81) tidak dipakai karena ΣF HS-nya membengkak.
# AMBANG_KELAYAKAN = 0,5
#   TalentWorks (2018), >6.000 lamaran di 118 industri: peluang interview naik
#   mulai ±40% kecocokan syarat, dan memenuhi 50% sama baiknya dengan 90%.
BETA = 0.6
AMBANG_KELAYAKAN = 0.5

# Porsi nilai MK vs kegiatan dalam S_k: bobot sama (Dawes, 1979); nilai akademik
#   prediktor sedang kinerja kerja (r = 0,21, Van Iddekinge dkk., 2024); magang
#   faktor paling berpengaruh bagi pemberi kerja (NACE Job Outlook).
PORSI_AKADEMIK = 0.5
# Kompetensi terpenuhi jika S_k >= 0,5 (setara nilai C "Cukup" di Pedoman Akademik Telkom).
AMBANG_TERPENUHI = 0.5

# Konversi indeks ke skala 0–1 bila nilai_angka kosong (harkat Telkom / 4).
KONVERSI_INDEKS = {"A": 1.0, "AB": 0.875, "B": 0.75, "BC": 0.625, "C": 0.5, "D": 0.25, "E": 0.0}

MAKS_TAG_HARD_SKILL = 3   # per kegiatan
MAKS_TAG_SOFT_SKILL = 3   # per kegiatan
PEMBAGI_SKOR_KEGIATAN = 10

# Dokumen: ukuran_file dalam KB.
MAKS_UKURAN_FILE_KB = 5120   # 5 MB
TIPE_FILE_DIIZINKAN = ("pdf", "jpg", "jpeg", "png")

HARD_SKILL = "HARD_SKILL"
SOFT_SKILL = "SOFT_SKILL"

# ---------------------------------------------------------------------------
# Kategori kegiatan (kode_kategori -> nama, urutan, skor maks, batas per kompetensi, rubrik)
# ---------------------------------------------------------------------------
KATEGORI_KEGIATAN = {
    "MAGANG": {
        "nama": "Magang",
        "urutan": 1,
        "skor_maks": 5,
        "batas_per_kompetensi": 10,
        "rubrik": {
            5: "≥ 3 bulan dan relevan",
            4: "< 3 bulan dan relevan",
        },
    },
    "SERTIFIKAT": {
        "nama": "Sertifikasi",
        "urutan": 2,
        "skor_maks": 4,
        "batas_per_kompetensi": 8,
        "rubrik": {
            4: "Profesional (misalnya AWS SAA, CISA, ISTQB CTFL)",
            3: "Fundamental (misalnya AWS CCP)",
            2: "Sertifikat course",
        },
    },
    "LOMBA": {
        "nama": "Lomba",
        "urutan": 3,
        "skor_maks": 3,
        "batas_per_kompetensi": 6,
        "rubrik": {
            3: "Juara nasional/internasional",
            2: "Juara regional atau finalis nasional",
            1: "Peserta",
        },
    },
    "PELATIHAN": {
        "nama": "Pelatihan/bootcamp",
        "urutan": 4,
        "skor_maks": 2,
        "batas_per_kompetensi": 4,
        "rubrik": {
            2: "≥ 40 jam dengan proyek/ujian",
            1: "< 40 jam",
        },
    },
    "SEMINAR": {
        "nama": "Seminar/webinar",
        "urutan": 5,
        "skor_maks": 1,
        "batas_per_kompetensi": 2,
        "rubrik": {
            1: "1 per kegiatan",
        },
    },
}

# ---------------------------------------------------------------------------
# Job profile (id_job_profile -> (kode_peminatan, nama_job_profile))
# ---------------------------------------------------------------------------
JOB_PROFILE = {
    1: ("EISD", "Software Engineer"),
    2: ("EISD", "IT Project Manager / Technical Program Manager"),
    3: ("EISD", "Product Designer"),
    4: ("EDM", "Data Analyst"),
    5: ("EDM", "Data Architect"),
    6: ("EDM", "Data Engineer"),
    7: ("SAG", "IT Governance"),
    8: ("SAG", "Enterprise Architect"),
    9: ("SAG", "IT Auditor"),
    10: ("EIM", "Network Engineer"),
    11: ("EIM", "Cybersecurity Engineer"),
    12: ("EIM", "Cloud Computing Engineer"),
    13: ("ERP", "Functional Consultant"),
    14: ("ERP", "Technical Consultant"),
    15: ("ERP", "SCM/Logistic Officer"),
}

# ---------------------------------------------------------------------------
# Frekuensi F per job role (KebutuhanKompetensi)
# ---------------------------------------------------------------------------
FREKUENSI = {
    # EISD · Software Engineer
    1: {
        HARD_SKILL: {  # ΣF = 33
            "HS-AI":      3,  # w 0,091
            "HS-DB":      4,  # w 0,121
            "HS-PRG":     8,  # w 0,242
            "HS-SDLC":    3,  # w 0,091
            "HS-CLD":     4,  # w 0,121
            "HS-SDS":     4,  # w 0,121
            "HS-WEB":     4,  # w 0,121
            "HS-ALG":     2,  # w 0,061
            "HS-TST":     1,  # w 0,030
        },
        SOFT_SKILL: {  # ΣF = 18
            "SS-EAL":     3,  # w 0,167
            "SS-X-KOM":   1,  # w 0,056
            "SS-ANL":     2,  # w 0,111
            "SS-LSI":     2,  # w 0,111
            "SS-RFA":     3,  # w 0,167
            "SS-DAD":     2,  # w 0,111
            "SS-CLL":     3,  # w 0,167
            "SS-CRE":     2,  # w 0,111
        },
    },
    # EISD · IT Project Manager / Technical Program Manager
    2: {
        HARD_SKILL: {  # ΣF = 15
            "HS-PM":      6,  # w 0,400
            "HS-AI":      2,  # w 0,133
            "HS-PRC":     3,  # w 0,200
            "HS-SDLC":    1,  # w 0,067
            "HS-DOC":     2,  # w 0,133
            "HS-DAT":     1,  # w 0,067
        },
        SOFT_SKILL: {  # ΣF = 14
            "SS-EAL":     4,  # w 0,286
            "SS-X-KOM":   4,  # w 0,286
            "SS-ANL":     2,  # w 0,143
            "SS-LSI":     3,  # w 0,214
            "SS-DAD":     1,  # w 0,071
        },
    },
    # EISD · Product Designer
    3: {
        HARD_SKILL: {  # ΣF = 14
            "HS-UXD":     6,  # w 0,429
            "HS-AI":      2,  # w 0,143
            "HS-PRT":     4,  # w 0,286
            "HS-DB":      2,  # w 0,143
        },
        SOFT_SKILL: {  # ΣF = 19
            "SS-EAL":     5,  # w 0,263
            "SS-X-KOM":   2,  # w 0,105
            "SS-ANL":     3,  # w 0,158
            "SS-LSI":     1,  # w 0,053
            "SS-RFA":     3,  # w 0,158
            "SS-DAD":     2,  # w 0,105
            "SS-CLL":     2,  # w 0,105
            "SS-CRE":     1,  # w 0,053
        },
    },
    # EDM · Data Analyst
    4: {
        HARD_SKILL: {  # ΣF = 25
            "HS-DAT":     6,  # w 0,240
            "HS-AI":      2,  # w 0,080
            "HS-DB":      4,  # w 0,160
            "HS-VIS":     4,  # w 0,160
            "HS-DMOD":    1,  # w 0,040
            "HS-STAT":    2,  # w 0,080
            "HS-BIG":     1,  # w 0,040
            "HS-PM":      2,  # w 0,080
            "HS-REQ":     2,  # w 0,080
            "HS-PRC":     1,  # w 0,040
        },
        SOFT_SKILL: {  # ΣF = 18
            "SS-EAL":     4,  # w 0,222
            "SS-X-KOM":   4,  # w 0,222
            "SS-ANL":     4,  # w 0,222
            "SS-DAD":     2,  # w 0,111
            "SS-CLL":     2,  # w 0,111
            "SS-LSI":     1,  # w 0,056
            "SS-CRE":     1,  # w 0,056
        },
    },
    # EDM · Data Architect
    5: {
        HARD_SKILL: {  # ΣF = 24
            "HS-PRG":     4,  # w 0,167
            "HS-DAT":     1,  # w 0,042
            "HS-AI":      4,  # w 0,167
            "HS-CLD":     5,  # w 0,208
            "HS-ETL":     2,  # w 0,083
            "HS-VIS":     1,  # w 0,042
            "HS-DMOD":    1,  # w 0,042
            "HS-STAT":    1,  # w 0,042
            "HS-ARC":     3,  # w 0,125
            "HS-INF":     2,  # w 0,083
        },
        SOFT_SKILL: {  # ΣF = 15
            "SS-EAL":     4,  # w 0,267
            "SS-X-KOM":   4,  # w 0,267
            "SS-ANL":     1,  # w 0,067
            "SS-DAD":     2,  # w 0,133
            "SS-CLL":     2,  # w 0,133
            "SS-LSI":     2,  # w 0,133
        },
    },
    # EDM · Data Engineer
    6: {
        HARD_SKILL: {  # ΣF = 32
            "HS-PRG":     6,  # w 0,188
            "HS-DAT":     2,  # w 0,062
            "HS-AI":      3,  # w 0,094
            "HS-CLD":     2,  # w 0,062
            "HS-DB":      3,  # w 0,094
            "HS-ETL":     5,  # w 0,156
            "HS-VIS":     1,  # w 0,031
            "HS-DMOD":    4,  # w 0,125
            "HS-STAT":    2,  # w 0,062
            "HS-BIG":     3,  # w 0,094
            "HS-SDLC":    1,  # w 0,031
        },
        SOFT_SKILL: {  # ΣF = 18
            "SS-EAL":     4,  # w 0,222
            "SS-X-KOM":   2,  # w 0,111
            "SS-ANL":     3,  # w 0,167
            "SS-DAD":     3,  # w 0,167
            "SS-CLL":     2,  # w 0,111
            "SS-CRE":     2,  # w 0,111
            "SS-RFA":     2,  # w 0,111
        },
    },
    # SAG · IT Governance
    7: {
        HARD_SKILL: {  # ΣF = 29
            "HS-RSK":     6,  # w 0,207
            "HS-CMP":     6,  # w 0,207
            "HS-AUD":     6,  # w 0,207
            "HS-GOV":     6,  # w 0,207
            "HS-DOC":     2,  # w 0,069
            "HS-PM":      2,  # w 0,069
            "HS-SEC":     1,  # w 0,034
        },
        SOFT_SKILL: {  # ΣF = 21
            "SS-LSI":     3,  # w 0,143
            "SS-X-KOM":   3,  # w 0,143
            "SS-EAL":     3,  # w 0,143
            "SS-ANL":     2,  # w 0,095
            "SS-CLL":     2,  # w 0,095
            "SS-TCH":     2,  # w 0,095
            "SS-MSA":     1,  # w 0,048
            "SS-DAD":     2,  # w 0,095
            "SS-RFA":     1,  # w 0,048
            "SS-RMO":     1,  # w 0,048
            "SS-CRE":     1,  # w 0,048
        },
    },
    # SAG · Enterprise Architect
    8: {
        HARD_SKILL: {  # ΣF = 44
            "HS-RSK":     2,  # w 0,045
            "HS-CMP":     4,  # w 0,091
            "HS-GOV":     2,  # w 0,045
            "HS-DOC":     2,  # w 0,045
            "HS-PM":      5,  # w 0,114
            "HS-ARC":     6,  # w 0,136
            "HS-EA":      6,  # w 0,136
            "HS-SEC":     2,  # w 0,045
            "HS-ERP":     2,  # w 0,045
            "HS-CLD":     3,  # w 0,068
            "HS-AI":      2,  # w 0,045
            "HS-INT":     2,  # w 0,045
            "HS-REQ":     2,  # w 0,045
            "HS-SDLC":    2,  # w 0,045
            "HS-TST":     2,  # w 0,045
        },
        SOFT_SKILL: {  # ΣF = 21
            "SS-LSI":     3,  # w 0,143
            "SS-X-KOM":   3,  # w 0,143
            "SS-EAL":     3,  # w 0,143
            "SS-ANL":     3,  # w 0,143
            "SS-CLL":     2,  # w 0,095
            "SS-MSA":     2,  # w 0,095
            "SS-RFA":     1,  # w 0,048
            "SS-SYS":     1,  # w 0,048
            "SS-RMO":     1,  # w 0,048
            "SS-SVC":     2,  # w 0,095
        },
    },
    # SAG · IT Auditor
    9: {
        HARD_SKILL: {  # ΣF = 35
            "HS-RSK":     6,  # w 0,171
            "HS-CMP":     4,  # w 0,114
            "HS-AUD":     6,  # w 0,171
            "HS-GOV":     3,  # w 0,086
            "HS-DOC":     6,  # w 0,171
            "HS-PM":      2,  # w 0,057
            "HS-SEC":     1,  # w 0,029
            "HS-ERP":     2,  # w 0,057
            "HS-CLD":     1,  # w 0,029
            "HS-ACC":     2,  # w 0,057
            "HS-DAT":     1,  # w 0,029
            "HS-DB":      1,  # w 0,029
        },
        SOFT_SKILL: {  # ΣF = 16
            "SS-LSI":     3,  # w 0,188
            "SS-X-KOM":   3,  # w 0,188
            "SS-EAL":     2,  # w 0,125
            "SS-ANL":     1,  # w 0,062
            "SS-CLL":     1,  # w 0,062
            "SS-TCH":     2,  # w 0,125
            "SS-MSA":     1,  # w 0,062
            "SS-DAD":     1,  # w 0,062
            "SS-RFA":     1,  # w 0,062
            "SS-SYS":     1,  # w 0,062
        },
    },
    # EIM · Network Engineer
    10: {
        HARD_SKILL: {  # ΣF = 36
            "HS-PRG":     3,  # w 0,083
            "HS-SEC":     4,  # w 0,111
            "HS-INF":     4,  # w 0,111
            "HS-CLD":     4,  # w 0,111
            "HS-OPS":     6,  # w 0,167
            "HS-NET":     6,  # w 0,167
            "HS-SDLC":    4,  # w 0,111
            "HS-IAC":     4,  # w 0,111
            "HS-AI":      1,  # w 0,028
        },
        SOFT_SKILL: {  # ΣF = 19
            "SS-LSI":     3,  # w 0,158
            "SS-EAL":     2,  # w 0,105
            "SS-ANL":     2,  # w 0,105
            "SS-TCH":     1,  # w 0,053
            "SS-X-KOM":   3,  # w 0,158
            "SS-SVC":     1,  # w 0,053
            "SS-CLL":     1,  # w 0,053
            "SS-RFA":     1,  # w 0,053
            "SS-DAD":     1,  # w 0,053
            "SS-MSA":     2,  # w 0,105
            "SS-RMO":     1,  # w 0,053
            "SS-SYS":     1,  # w 0,053
        },
    },
    # EIM · Cybersecurity Engineer
    11: {
        HARD_SKILL: {  # ΣF = 33
            "HS-PRG":     6,  # w 0,182
            "HS-SEC":     6,  # w 0,182
            "HS-INF":     4,  # w 0,121
            "HS-CLD":     3,  # w 0,091
            "HS-NET":     2,  # w 0,061
            "HS-SDLC":    2,  # w 0,061
            "HS-DOC":     2,  # w 0,061
            "HS-IR":      4,  # w 0,121
            "HS-RSK":     2,  # w 0,061
            "HS-WEB":     2,  # w 0,061
        },
        SOFT_SKILL: {  # ΣF = 19
            "SS-LSI":     3,  # w 0,158
            "SS-EAL":     3,  # w 0,158
            "SS-ANL":     3,  # w 0,158
            "SS-TCH":     2,  # w 0,105
            "SS-X-KOM":   3,  # w 0,158
            "SS-SVC":     1,  # w 0,053
            "SS-CLL":     2,  # w 0,105
            "SS-RFA":     2,  # w 0,105
        },
    },
    # EIM · Cloud Computing Engineer
    12: {
        HARD_SKILL: {  # ΣF = 50
            "HS-PRG":     6,  # w 0,120
            "HS-SEC":     2,  # w 0,040
            "HS-INF":     5,  # w 0,100
            "HS-CLD":     6,  # w 0,120
            "HS-OPS":     6,  # w 0,120
            "HS-NET":     2,  # w 0,040
            "HS-SDLC":    2,  # w 0,040
            "HS-IAC":     2,  # w 0,040
            "HS-DOC":     4,  # w 0,080
            "HS-SUP":     4,  # w 0,080
            "HS-AI":      1,  # w 0,020
            "HS-ARC":     2,  # w 0,040
            "HS-BIG":     2,  # w 0,040
            "HS-DB":      2,  # w 0,040
            "HS-ETL":     2,  # w 0,040
            "HS-INT":     2,  # w 0,040
        },
        SOFT_SKILL: {  # ΣF = 12
            "SS-LSI":     2,  # w 0,167
            "SS-EAL":     2,  # w 0,167
            "SS-ANL":     1,  # w 0,083
            "SS-TCH":     2,  # w 0,167
            "SS-SVC":     2,  # w 0,167
            "SS-CLL":     1,  # w 0,083
            "SS-RFA":     1,  # w 0,083
            "SS-DAD":     1,  # w 0,083
        },
    },
    # ERP · Functional Consultant
    13: {
        HARD_SKILL: {  # ΣF = 41
            "HS-SCM":     2,  # w 0,049
            "HS-ERP":     6,  # w 0,146
            "HS-PRC":     6,  # w 0,146
            "HS-DOC":     6,  # w 0,146
            "HS-REQ":     6,  # w 0,146
            "HS-OPS":     2,  # w 0,049
            "HS-TST":     2,  # w 0,049
            "HS-SUP":     4,  # w 0,098
            "HS-ACC":     3,  # w 0,073
            "HS-PM":      3,  # w 0,073
            "HS-INF":     1,  # w 0,024
        },
        SOFT_SKILL: {  # ΣF = 23
            "SS-DAD":     3,  # w 0,130
            "SS-EAL":     3,  # w 0,130
            "SS-X-KOM":   3,  # w 0,130
            "SS-ANL":     3,  # w 0,130
            "SS-RFA":     3,  # w 0,130
            "SS-SVC":     3,  # w 0,130
            "SS-CRE":     1,  # w 0,043
            "SS-CLL":     1,  # w 0,043
            "SS-MSA":     2,  # w 0,087
            "SS-LSI":     1,  # w 0,043
        },
    },
    # ERP · Technical Consultant
    14: {
        HARD_SKILL: {  # ΣF = 58
            "HS-ERP":     6,  # w 0,103
            "HS-PRC":     2,  # w 0,034
            "HS-DOC":     6,  # w 0,103
            "HS-REQ":     6,  # w 0,103
            "HS-OPS":     6,  # w 0,103
            "HS-TST":     6,  # w 0,103
            "HS-SUP":     2,  # w 0,034
            "HS-INT":     6,  # w 0,103
            "HS-PRG":     6,  # w 0,103
            "HS-WEB":     5,  # w 0,086
            "HS-CLD":     4,  # w 0,069
            "HS-AI":      2,  # w 0,034
            "HS-DB":      1,  # w 0,017
        },
        SOFT_SKILL: {  # ΣF = 24
            "SS-DAD":     3,  # w 0,125
            "SS-EAL":     3,  # w 0,125
            "SS-X-KOM":   3,  # w 0,125
            "SS-ANL":     3,  # w 0,125
            "SS-RFA":     3,  # w 0,125
            "SS-SVC":     2,  # w 0,083
            "SS-CRE":     2,  # w 0,083
            "SS-CLL":     3,  # w 0,125
            "SS-MSA":     2,  # w 0,083
        },
    },
    # ERP · SCM/Logistic Officer
    15: {
        HARD_SKILL: {  # ΣF = 15
            "HS-SCM":     6,  # w 0,400
            "HS-ERP":     2,  # w 0,133
            "HS-PRC":     3,  # w 0,200
            "HS-DAT":     4,  # w 0,267
        },
        SOFT_SKILL: {  # ΣF = 19
            "SS-DAD":     3,  # w 0,158
            "SS-EAL":     3,  # w 0,158
            "SS-X-KOM":   3,  # w 0,158
            "SS-ANL":     2,  # w 0,105
            "SS-RFA":     2,  # w 0,105
            "SS-SVC":     1,  # w 0,053
            "SS-CRE":     2,  # w 0,105
            "SS-CLL":     1,  # w 0,053
            "SS-LSI":     1,  # w 0,053
            "SS-RMO":     1,  # w 0,053
        },
    },
}


def _hitung_bobot(frekuensi):
    bobot = {}
    for id_job, per_jenis in frekuensi.items():
        bobot[id_job] = {}
        for jenis, f in per_jenis.items():
            total = sum(f.values())
            bobot[id_job][jenis] = {k: v / total for k, v in f.items()}
    return bobot


# BOBOT[1][HARD_SKILL]["HS-PRG"] -> 0.2424...
BOBOT = _hitung_bobot(FREKUENSI)
