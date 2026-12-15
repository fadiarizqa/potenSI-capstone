"""Tes bobot_potensi.py terhadap contoh dan aturan Master Data PotenSI v1.3."""

from pathlib import Path

import pytest

from bobot_potensi import (
    Kegiatan, MasterData, NilaiMK, Parameter, PemetaanMK, Tag,
    bobot_4_desimal, hitung_bobot, hitung_kecocokan, hitung_profil,
    hitung_skor_akademik, hitung_skor_kegiatan, hitung_skor_peminatan,
    pisah_jenis, skor_gabungan, status_kompetensi, validasi_kegiatan, HasilJobRole,
)

SEED = Path(__file__).with_name("PotenSI_Seed_Master_Data.json")


@pytest.fixture(scope="module")
def master():
    m = MasterData.dari_seed(SEED)
    return MasterData.dari_seed(SEED, sks={k: 3 for k in m.sks})


# --- 4.1 bobot ---------------------------------------------------------------

def test_bobot_semua_job_role_total_satu(master):
    assert len(master.frekuensi) == 15
    for jr, f in master.frekuensi.items():
        for bagian in pisah_jenis(f):
            assert sum(hitung_bobot(bagian).values()) == pytest.approx(1.0), jr
            assert round(sum(bobot_4_desimal(bagian).values()), 4) == 1.0, jr


def test_bobot_contoh_it_project_manager(master):
    hard, _ = pisah_jenis(master.frekuensi["EISD-ITPM"])
    assert sum(hard.values()) == 32
    assert hitung_bobot(hard)["HS-PM"] == pytest.approx(6 / 32)


def test_sigma_f_sesuai_master(master):
    harapan = {"EISD-SE": (49, 12), "EISD-ITPM": (32, 14), "EISD-PD": (22, 19), "EDM-DA": (32, 18),
               "EDM-DARC": (37, 15), "EDM-DE": (59, 17), "SAG-ITG": (34, 17), "SAG-EA": (48, 18),
               "SAG-ITA": (43, 23), "EIM-NE": (30, 9), "EIM-CSE": (31, 16), "EIM-CCE": (36, 12),
               "ERP-FC": (42, 18), "ERP-TC": (58, 13), "ERP-SCM": (15, 14)}
    for jr, (h, s) in harapan.items():
        fh, fs = pisah_jenis(master.frekuensi[jr])
        assert (sum(fh.values()), sum(fs.values())) == (h, s), jr


def test_master_valid(master):
    assert master.validasi() == []
    assert len(master.pemetaan) == 131


# --- 4.3 A_k -------------------------------------------------------------------

PETA_DB = [PemetaanMK("MK-BD", "HS-DB", "utama", 1.0), PemetaanMK("MK-DWBI", "HS-DB", "pendukung", 0.5)]


def test_akademik_contoh_master():
    nilai = [NilaiMK("MK-BD", 3, "AB"), NilaiMK("MK-DWBI", 3, "B")]
    hasil = hitung_skor_akademik("HS-DB", nilai, PETA_DB)
    assert hasil.skor == pytest.approx(0.833, abs=1e-3)
    assert (hasil.mk_dihitung, hasil.mk_terpetakan) == (2, 2)


def test_akademik_mk_belum_diambil_dikeluarkan():
    nilai = [NilaiMK("MK-BD", 3, "A"), NilaiMK("MK-DWBI", 3, None, sudah_diambil=False)]
    hasil = hitung_skor_akademik("HS-DB", nilai, PETA_DB)
    assert hasil.skor == pytest.approx(1.0)
    assert hasil.mk_dihitung == 1


def test_akademik_tidak_tersedia():
    assert hitung_skor_akademik("HS-CLD", [NilaiMK("MK-BD", 3, "A")], PETA_DB).skor is None


def test_akademik_nilai_tidak_dikenal():
    with pytest.raises(ValueError):
        hitung_skor_akademik("HS-DB", [NilaiMK("MK-BD", 3, "X")], PETA_DB)


# --- 4.4 N_k -------------------------------------------------------------------

def keg(id_, kat, skor, tags, status="diverifikasi"):
    return Kegiatan(id_, kat, skor, status, tuple(tags))


def test_kegiatan_tag_utama_dan_pendukung():
    k = keg(1, "MAGANG", 5, [Tag("HS-DAT", "utama"), Tag("HS-VIS", "pendukung")])
    assert hitung_skor_kegiatan("HS-DAT", [k]) == pytest.approx(0.5)
    assert hitung_skor_kegiatan("HS-VIS", [k]) == pytest.approx(0.25)


def test_kegiatan_batas_kategori_dan_maks_satu():
    seminar = [keg(i, "SEMINAR", 1, [Tag("HS-DAT", "utama")]) for i in range(5)]
    assert hitung_skor_kegiatan("HS-DAT", seminar) == pytest.approx(0.2)   # batas 2
    banyak = [keg(i, "MAGANG", 5, [Tag("HS-DAT", "utama")]) for i in range(3)] + \
             [keg(9, "SERTIFIKAT", 4, [Tag("HS-DAT", "utama")]) for _ in range(2)]
    assert hitung_skor_kegiatan("HS-DAT", banyak) == 1.0                  # 10 + 8 > T


def test_kegiatan_belum_diverifikasi_dan_tag_ditolak():
    a = keg(1, "LOMBA", 3, [Tag("HS-PRG", "utama")], status="menunggu")
    b = keg(2, "LOMBA", 3, [Tag("HS-PRG", "utama", disetujui=False), Tag("SS-ANL", "utama")])
    assert hitung_skor_kegiatan("HS-PRG", [a, b]) == 0.0
    assert hitung_skor_kegiatan("SS-ANL", [b]) == pytest.approx(0.3)


def test_magang_tidak_relevan():
    k = keg(1, "MAGANG", 2, [Tag("SS-EAL", "utama")])
    assert validasi_kegiatan(k) == []
    assert hitung_skor_kegiatan("SS-EAL", [k]) == pytest.approx(0.2)
    assert validasi_kegiatan(keg(2, "MAGANG", 5, [Tag("SS-EAL", "utama")]))


def test_validasi_tag():
    assert validasi_kegiatan(keg(1, "LOMBA", 3, [Tag("HS-PRG", "pendukung")]))           # tanpa utama
    assert validasi_kegiatan(keg(1, "LOMBA", 3, [Tag("HS-PRG", "utama"), Tag("HS-WEB", "utama")]))
    tiga = [Tag("HS-PRG", "utama")] + [Tag(k, "pendukung") for k in ("HS-WEB", "HS-DB", "HS-SDS")]
    assert validasi_kegiatan(keg(1, "LOMBA", 3, tiga))                                    # > 2 pendukung
    assert validasi_kegiatan(keg(1, "LOMBA", 4, [Tag("HS-PRG", "utama")]))                # skor > maks


# --- 4.5 S_k dan status -------------------------------------------------------

def test_skor_gabungan_contoh_master():
    assert skor_gabungan(0.833, 0.40) == pytest.approx(0.6598)
    assert skor_gabungan(None, 0.60) == 0.60


@pytest.mark.parametrize("s,harapan", [(0.75, "kuat"), (0.7499, "terpenuhi"), (0.5, "terpenuhi"), (0.4999, "belum")])
def test_status_batas(s, harapan):
    assert status_kompetensi(s) == harapan


def test_parameter_tidak_valid():
    with pytest.raises(ValueError):
        Parameter(alpha=1.2)


# --- 4.6 V, gap; 4.7 peminatan -----------------------------------------------

def test_kecocokan_sederhana():
    f = {"HS-A1": 2, "HS-B1": 2, "SS-C1": 1}
    with pytest.raises(ValueError):  # kode harus HS-/SS-
        hitung_kecocokan("X", "P", {"XX": 1}, {})
    h = hitung_kecocokan("X", "P", f, {"HS-A1": 1.0, "HS-B1": 0.0, "SS-C1": 0.5})
    assert h.v_hard == pytest.approx(0.5)
    assert h.v_soft == pytest.approx(0.5)
    assert h.v == pytest.approx(0.5) and h.layak
    assert h.kompetensi_terpenuhi == 2 and h.jumlah_kompetensi == 3
    assert [g.kode_kompetensi for g in h.gap_prioritas] == ["HS-B1"]


def test_peminatan_max_dan_seri():
    def hj(jr, p, v):
        return HasilJobRole(jr, p, 0, 0, v, v >= 0.5, 0, 0)
    hasil = [hj("a", "P1", 0.7), hj("b", "P1", 0.1), hj("c", "P2", 0.7), hj("d", "P2", 0.5)]
    sp = hitung_skor_peminatan(hasil)
    assert [s.kode_peminatan for s in sp] == ["P2", "P1"]  # seri 0,7 → rata-rata lebih tinggi
    assert sp[0].skor == 0.7


# --- orkestrasi ----------------------------------------------------------------

def test_profil_lengkap(master):
    profil = hitung_profil(
        master,
        nilai=[("MK-BD", "AB", True), ("MK-DWBI", "B", True), ("MK-DM", "A", True), ("MK-PPL", None, False)],
        kegiatan=[keg(1, "MAGANG", 5, [Tag("HS-DAT", "utama"), Tag("SS-ANL", "utama")]),
                  keg(2, "LOMBA", 3, [Tag("HS-PRG", "pendukung")])],  # tidak valid
    )
    assert len(profil.hasil_job_role) == 15
    assert [h.peringkat for h in profil.hasil_job_role] == list(range(1, 16))
    assert len(profil.skor_peminatan) == 5
    assert any("Kegiatan 2" in p for p in profil.peringatan)
    assert profil.skor_kompetensi["HS-DB"].skor_akademik == pytest.approx(0.833, abs=1e-3)
    assert profil.skor_kompetensi["HS-CLD"].skor_akademik is None
    assert profil.hasil_job_role[0].kode_job_role.startswith("EDM-")


def test_profil_tanpa_sks_ditolak():
    m = MasterData.dari_seed(SEED)  # SKS di seed masih null
    with pytest.raises(ValueError, match="SKS"):
        hitung_profil(m, nilai=[("MK-BD", "A", True)], kegiatan=[])
