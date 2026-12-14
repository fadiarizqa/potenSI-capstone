"""
bobot_potensi.py — Perhitungan kecocokan talenta PotenSI.

Mengikuti Dokumen Master Data PotenSI v1.3 (15 Des 2026), Bagian 4 dan 9:

    w_k   = F_k / ΣF                                   (4.1, per jenis hard/soft)
    A_k   = [Σ indeks·SKS·f_m / Σ SKS·f_m] / 4          (4.3, hanya MK sudah_diambil)
    N_k   = min( Σ_c min(Σ skor·f_tag, batas_c) / T , 1 )  (4.4, hanya kegiatan diverifikasi)
    S_k   = α·A_k + (1−α)·N_k ; S_k = N_k bila A_k tidak tersedia   (4.5)
    V     = β·Σ_HS w·S + (1−β)·Σ_SS w·S ;  layak bila V ≥ ambang     (4.6)
    gap_k = w_k (1 − S_k)                                            (4.6)
    skor_peminatan = max V job role, seri dipecah rata-rata V        (4.7)

Parameter yang sudah disahkan Kaprodi: β = 0,6 dan ambang kelayakan 0,5.
α = 0,6 ditetapkan mengikuti β (batasan B-7).

Modul ini murni (tanpa akses basis data). Lapisan service/repository mengisi
dataclass di bawah dari tabel, lalu memanggil `hitung_profil()`.
"""

from __future__ import annotations

import json
from dataclasses import dataclass, field
from pathlib import Path
from typing import Iterable, Literal, Mapping, Optional

Jenis = Literal["hard", "soft"]
PeranTag = Literal["utama", "pendukung"]
KategoriPemetaan = Literal["utama", "pendukung", "soft"]
StatusKompetensi = Literal["kuat", "terpenuhi", "belum"]

# ---------------------------------------------------------------------------
# Parameter dan konstanta (Bagian 4.2, 9.1, 9.2)
# ---------------------------------------------------------------------------

SKALA_NILAI: dict[str, float] = {"A": 4.0, "AB": 3.5, "B": 3.0, "BC": 2.5, "C": 2.0, "D": 1.0, "E": 0.0}
INDEKS_MAKS = 4.0


@dataclass(frozen=True)
class KategoriKegiatan:
    kode: str
    urutan: int
    skor_maks: int
    batas_per_kompetensi: int


KATEGORI_KEGIATAN: dict[str, KategoriKegiatan] = {
    k.kode: k
    for k in (
        KategoriKegiatan("MAGANG", 1, 5, 10),
        KategoriKegiatan("SERTIFIKAT", 2, 4, 8),
        KategoriKegiatan("LOMBA", 3, 3, 6),
        KategoriKegiatan("PELATIHAN", 4, 2, 4),
        KategoriKegiatan("SEMINAR", 5, 1, 2),
    )
}
SKOR_MAGANG_TIDAK_RELEVAN = 2


@dataclass(frozen=True)
class Parameter:
    """Satu baris aktif tabel parameter_perhitungan."""

    alpha: float = 0.6               # porsi akademik dalam S_k
    beta: float = 0.6                # porsi hard skill dalam V (disahkan Kaprodi)
    ambang_kelayakan: float = 0.5    # V ≥ ambang → layak (disahkan Kaprodi)
    ambang_kuat: float = 0.75
    ambang_terpenuhi: float = 0.5
    pembagi_t: float = 10.0          # batas kategori tertinggi (MAGANG)
    f_tag_utama: float = 1.0
    f_tag_pendukung: float = 0.5
    gap_maks_per_jenis: int = 3

    def __post_init__(self) -> None:
        for nama in ("alpha", "beta", "ambang_kelayakan", "ambang_kuat", "ambang_terpenuhi"):
            nilai = getattr(self, nama)
            if not 0.0 <= nilai <= 1.0:
                raise ValueError(f"{nama} harus 0–1, didapat {nilai}")
        if self.ambang_terpenuhi > self.ambang_kuat:
            raise ValueError("ambang_terpenuhi tidak boleh lebih besar dari ambang_kuat")
        if self.pembagi_t <= 0:
            raise ValueError("pembagi_t harus > 0")

    def f_tag(self, peran: PeranTag) -> float:
        return self.f_tag_utama if peran == "utama" else self.f_tag_pendukung


PARAMETER_DEFAULT = Parameter()

# ---------------------------------------------------------------------------
# Struktur data masukan
# ---------------------------------------------------------------------------


def jenis_kompetensi(kode: str) -> Jenis:
    """Prefix HS- atau SS- menentukan jenis (Master Data Bagian 2)."""
    if kode.startswith("HS-"):
        return "hard"
    if kode.startswith("SS-"):
        return "soft"
    raise ValueError(f"Kode kompetensi tidak dikenal: {kode}")


@dataclass(frozen=True)
class PemetaanMK:
    """Satu baris pemetaan_kompetensi."""

    kode_mk: str
    kode_kompetensi: str
    kategori: KategoriPemetaan
    f: float  # 1.0 utama, 0.5 pendukung, 0.5 soft


@dataclass(frozen=True)
class NilaiMK:
    """Satu baris nilai_mata_kuliah milik pengajuan."""

    kode_mk: str
    sks: int
    nilai_huruf: Optional[str]
    sudah_diambil: bool = True

    @property
    def dihitung(self) -> bool:
        return self.sudah_diambil and self.nilai_huruf is not None


@dataclass(frozen=True)
class Tag:
    kode_kompetensi: str
    peran: PeranTag
    disetujui: bool = True


@dataclass(frozen=True)
class Kegiatan:
    """Satu baris kegiatan_non_akademik beserta tag-nya."""

    id_kegiatan: int
    kode_kategori: str
    skor: int
    status_verifikasi: Literal["menunggu", "diverifikasi", "ditolak"]
    tags: tuple[Tag, ...] = ()

    @property
    def dihitung(self) -> bool:
        return self.status_verifikasi == "diverifikasi"

    @property
    def relevan(self) -> bool:
        """Relevan bila minimal satu tag hard skill disetujui Prodi (Bagian 9.1)."""
        return any(t.disetujui and jenis_kompetensi(t.kode_kompetensi) == "hard" for t in self.tags)


# ---------------------------------------------------------------------------
# 4.1 Bobot job role
# ---------------------------------------------------------------------------


def hitung_bobot(frekuensi: Mapping[str, int]) -> dict[str, float]:
    """w_k = F_k / ΣF tanpa pembulatan. `frekuensi` berisi satu jenis (hard ATAU soft)."""
    if any(f < 0 for f in frekuensi.values()):
        raise ValueError("Frekuensi tidak boleh negatif")
    total = sum(frekuensi.values())
    if total == 0:
        return {}
    return {k: f / total for k, f in frekuensi.items() if f > 0}


def bobot_4_desimal(frekuensi: Mapping[str, int]) -> dict[str, float]:
    """Bobot dibulatkan 4 desimal dengan total tepat 1,0000 (largest remainder).

    Untuk kolom job_role_kompetensi.bobot DECIMAL(5,4) dan tampilan saja.
    Perhitungan V tetap memakai `hitung_bobot()`.
    """
    total = sum(frekuensi.values())
    if total == 0:
        return {}
    mentah = {k: f / total * 10_000 for k, f in frekuensi.items() if f > 0}
    bulat = {k: int(v) for k, v in mentah.items()}
    sisa = 10_000 - sum(bulat.values())
    for k in sorted(mentah, key=lambda k: (-(mentah[k] - bulat[k]), k))[:sisa]:
        bulat[k] += 1
    return {k: v / 10_000 for k, v in bulat.items()}


def pisah_jenis(frekuensi: Mapping[str, int]) -> tuple[dict[str, int], dict[str, int]]:
    hard = {k: v for k, v in frekuensi.items() if jenis_kompetensi(k) == "hard"}
    soft = {k: v for k, v in frekuensi.items() if jenis_kompetensi(k) == "soft"}
    return hard, soft


# ---------------------------------------------------------------------------
# 4.3 Skor akademik A_k
# ---------------------------------------------------------------------------


@dataclass(frozen=True)
class HasilAkademik:
    skor: Optional[float]   # None = tidak tersedia
    mk_dihitung: int        # cakupan, mis. "berdasarkan 2 dari 3 MK"
    mk_terpetakan: int


def hitung_skor_akademik(
    kode_kompetensi: str,
    nilai: Iterable[NilaiMK],
    pemetaan: Iterable[PemetaanMK],
) -> HasilAkademik:
    peta = {p.kode_mk: p.f for p in pemetaan if p.kode_kompetensi == kode_kompetensi}
    pembilang = penyebut = 0.0
    dihitung = 0
    for n in nilai:
        f = peta.get(n.kode_mk)
        if f is None or not n.dihitung:
            continue
        if n.nilai_huruf not in SKALA_NILAI:
            raise ValueError(f"Nilai huruf tidak dikenal: {n.nilai_huruf} ({n.kode_mk})")
        if n.sks <= 0:
            raise ValueError(f"SKS harus > 0 ({n.kode_mk})")
        pembilang += SKALA_NILAI[n.nilai_huruf] * n.sks * f
        penyebut += n.sks * f
        dihitung += 1
    skor = (pembilang / penyebut) / INDEKS_MAKS if penyebut > 0 else None
    return HasilAkademik(skor, dihitung, len(peta))


# ---------------------------------------------------------------------------
# 4.4 Skor kegiatan N_k
# ---------------------------------------------------------------------------


def validasi_kegiatan(k: Kegiatan) -> list[str]:
    """Kembalikan daftar pelanggaran aturan (kosong = valid)."""
    galat: list[str] = []
    kat = KATEGORI_KEGIATAN.get(k.kode_kategori)
    if kat is None:
        return [f"Kategori tidak dikenal: {k.kode_kategori}"]
    if not 0 <= k.skor <= kat.skor_maks:
        galat.append(f"Skor {k.skor} di luar 0–{kat.skor_maks} untuk {kat.kode}")
    for jenis in ("hard", "soft"):
        tags = [t for t in k.tags if jenis_kompetensi(t.kode_kompetensi) == jenis]
        utama = sum(t.peran == "utama" for t in tags)
        pendukung = sum(t.peran == "pendukung" for t in tags)
        if tags and utama != 1:
            galat.append(f"Tag {jenis}: harus tepat 1 utama, didapat {utama}")
        if pendukung > 2:
            galat.append(f"Tag {jenis}: maksimal 2 pendukung, didapat {pendukung}")
        if len({t.kode_kompetensi for t in tags}) != len(tags):
            galat.append(f"Tag {jenis}: kode kompetensi ganda")
    if not k.tags:
        galat.append("Kegiatan belum punya tag")
    if k.dihitung and not k.relevan:
        if k.kode_kategori == "MAGANG" and k.skor > SKOR_MAGANG_TIDAK_RELEVAN:
            galat.append("Magang tidak relevan: skor maksimal 2")
    return galat


def hitung_skor_kegiatan(
    kode_kompetensi: str,
    kegiatan: Iterable[Kegiatan],
    param: Parameter = PARAMETER_DEFAULT,
) -> float:
    jenis = jenis_kompetensi(kode_kompetensi)
    per_kategori: dict[str, float] = {}
    for k in kegiatan:
        if not k.dihitung:
            continue
        # Kegiatan tidak relevan hanya boleh menyumbang soft skill.
        if jenis == "hard" and not k.relevan:
            continue
        for t in k.tags:
            if t.kode_kompetensi == kode_kompetensi and t.disetujui:
                per_kategori[k.kode_kategori] = per_kategori.get(k.kode_kategori, 0.0) + k.skor * param.f_tag(t.peran)
    total = sum(min(v, KATEGORI_KEGIATAN[c].batas_per_kompetensi) for c, v in per_kategori.items())
    return min(total / param.pembagi_t, 1.0)


# ---------------------------------------------------------------------------
# 4.5–4.6 Skor gabungan dan status
# ---------------------------------------------------------------------------


def skor_gabungan(a_k: Optional[float], n_k: float, param: Parameter = PARAMETER_DEFAULT) -> float:
    if a_k is None:
        return n_k
    return param.alpha * a_k + (1 - param.alpha) * n_k


def status_kompetensi(s_k: float, param: Parameter = PARAMETER_DEFAULT) -> StatusKompetensi:
    if s_k >= param.ambang_kuat:
        return "kuat"
    if s_k >= param.ambang_terpenuhi:
        return "terpenuhi"
    return "belum"


@dataclass(frozen=True)
class SkorKompetensi:
    kode_kompetensi: str
    skor_akademik: Optional[float]
    skor_kegiatan: float
    skor_gabungan: float
    status: StatusKompetensi
    mk_dihitung: int = 0
    mk_terpetakan: int = 0


def hitung_skor_kompetensi(
    kode_kompetensi: str,
    nilai: Iterable[NilaiMK],
    pemetaan: Iterable[PemetaanMK],
    kegiatan: Iterable[Kegiatan],
    param: Parameter = PARAMETER_DEFAULT,
) -> SkorKompetensi:
    a = hitung_skor_akademik(kode_kompetensi, nilai, pemetaan)
    n = hitung_skor_kegiatan(kode_kompetensi, kegiatan, param)
    s = skor_gabungan(a.skor, n, param)
    return SkorKompetensi(kode_kompetensi, a.skor, n, s, status_kompetensi(s, param), a.mk_dihitung, a.mk_terpetakan)


# ---------------------------------------------------------------------------
# 4.6 Kecocokan job role
# ---------------------------------------------------------------------------


@dataclass(frozen=True)
class Gap:
    kode_kompetensi: str
    jenis: Jenis
    gap: float


@dataclass
class HasilJobRole:
    kode_job_role: str
    kode_peminatan: str
    v_hard: float
    v_soft: float
    v: float
    layak: bool
    kompetensi_terpenuhi: int
    jumlah_kompetensi: int
    gap_prioritas: list[Gap] = field(default_factory=list)
    peringkat: int = 0


def hitung_kecocokan(
    kode_job_role: str,
    kode_peminatan: str,
    frekuensi: Mapping[str, int],
    skor: Mapping[str, float],
    param: Parameter = PARAMETER_DEFAULT,
) -> HasilJobRole:
    """`frekuensi` = F per kompetensi job role (hard dan soft); `skor` = S_k mahasiswa."""
    f_hard, f_soft = pisah_jenis(frekuensi)
    w_hard, w_soft = hitung_bobot(f_hard), hitung_bobot(f_soft)
    s = lambda k: skor.get(k, 0.0)  # kompetensi tanpa data → S_k = 0
    v_hard = sum(w * s(k) for k, w in w_hard.items())
    v_soft = sum(w * s(k) for k, w in w_soft.items())
    v = param.beta * v_hard + (1 - param.beta) * v_soft

    semua = {**w_hard, **w_soft}
    terpenuhi = sum(1 for k in semua if s(k) >= param.ambang_terpenuhi)

    gaps: list[Gap] = []
    for jenis, bobot in (("hard", w_hard), ("soft", w_soft)):
        kandidat = [Gap(k, jenis, w * (1 - s(k))) for k, w in bobot.items() if s(k) < param.ambang_terpenuhi]
        kandidat.sort(key=lambda g: (-g.gap, g.kode_kompetensi))
        gaps.extend(kandidat[: param.gap_maks_per_jenis])

    return HasilJobRole(
        kode_job_role, kode_peminatan, v_hard, v_soft, v,
        layak=v >= param.ambang_kelayakan,
        kompetensi_terpenuhi=terpenuhi,
        jumlah_kompetensi=len(semua),
        gap_prioritas=gaps,
    )


def urutkan_hasil(hasil: list[HasilJobRole]) -> list[HasilJobRole]:
    """Peringkat 1..n berdasarkan V (seri: kode job role)."""
    urut = sorted(hasil, key=lambda h: (-h.v, h.kode_job_role))
    for i, h in enumerate(urut, 1):
        h.peringkat = i
    return urut


# ---------------------------------------------------------------------------
# 4.7 Skor per peminatan
# ---------------------------------------------------------------------------


@dataclass(frozen=True)
class SkorPeminatan:
    kode_peminatan: str
    skor: float
    rata_rata_v: float
    peringkat: int


def hitung_skor_peminatan(hasil: Iterable[HasilJobRole]) -> list[SkorPeminatan]:
    grup: dict[str, list[float]] = {}
    for h in hasil:
        grup.setdefault(h.kode_peminatan, []).append(h.v)
    data = [(p, max(vs), sum(vs) / len(vs)) for p, vs in grup.items()]
    data.sort(key=lambda x: (-x[1], -x[2], x[0]))
    return [SkorPeminatan(p, skor, rata, i) for i, (p, skor, rata) in enumerate(data, 1)]


# ---------------------------------------------------------------------------
# Master data dan orkestrasi (4.8)
# ---------------------------------------------------------------------------


@dataclass
class MasterData:
    job_role: dict[str, str]                       # kode_job_role -> kode_peminatan
    frekuensi: dict[str, dict[str, int]]           # kode_job_role -> {kode_kompetensi: F}
    pemetaan: list[PemetaanMK]
    sks: dict[str, Optional[int]]                  # kode_mk -> SKS (dari Kurikulum 2024)

    @classmethod
    def dari_seed(cls, path: str | Path, sks: Optional[Mapping[str, int]] = None) -> "MasterData":
        seed = json.loads(Path(path).read_text(encoding="utf-8"))
        job_role = {j["kode"]: j["peminatan"] for j in seed["job_role"]}
        frek: dict[str, dict[str, int]] = {k: {} for k in job_role}
        for r in seed["job_role_kompetensi"]:
            frek[r["job_role"]][r["kompetensi"]] = int(r["frekuensi"])
        pemetaan = [PemetaanMK(r["mk"], r["kompetensi"], r["kategori"], float(r["f"])) for r in seed["mk_kompetensi"]]
        sks_mk: dict[str, Optional[int]] = {m["kode"]: m.get("sks") for m in seed["mata_kuliah"]}
        if sks:
            sks_mk.update(sks)
        return cls(job_role, frek, pemetaan, sks_mk)

    def kompetensi_dipakai(self) -> set[str]:
        return {k for f in self.frekuensi.values() for k in f}

    def validasi(self) -> list[str]:
        galat = []
        for jr, f in self.frekuensi.items():
            h, s = pisah_jenis(f)
            if not h or not s:
                galat.append(f"{jr}: bobot hard atau soft kosong")
        for p in self.pemetaan:
            if p.kode_mk not in self.sks:
                galat.append(f"Pemetaan ke MK tidak dikenal: {p.kode_mk}")
        return galat


@dataclass
class ProfilTalenta:
    skor_kompetensi: dict[str, SkorKompetensi]
    hasil_job_role: list[HasilJobRole]
    skor_peminatan: list[SkorPeminatan]
    peringatan: list[str]


def hitung_profil(
    master: MasterData,
    nilai: Iterable[tuple[str, Optional[str], bool]],
    kegiatan: Iterable[Kegiatan],
    param: Parameter = PARAMETER_DEFAULT,
) -> ProfilTalenta:
    """Hitung seluruh profil satu pengajuan.

    `nilai` berisi (kode_mk, nilai_huruf, sudah_diambil). SKS diambil dari master.
    Kegiatan yang tidak lolos `validasi_kegiatan` dilewati dan dicatat di peringatan.
    """
    peringatan: list[str] = []
    daftar_nilai: list[NilaiMK] = []
    for kode_mk, huruf, diambil in nilai:
        sks = master.sks.get(kode_mk)
        if kode_mk not in master.sks:
            peringatan.append(f"MK {kode_mk} tidak ada di master, dilewati")
            continue
        if diambil and huruf is not None and not sks:
            raise ValueError(f"SKS untuk {kode_mk} belum diisi di master data")
        daftar_nilai.append(NilaiMK(kode_mk, sks or 0, huruf, diambil))

    kegiatan_valid: list[Kegiatan] = []
    for k in kegiatan:
        galat = validasi_kegiatan(k)
        if galat:
            peringatan.append(f"Kegiatan {k.id_kegiatan} dilewati: {'; '.join(galat)}")
        else:
            kegiatan_valid.append(k)

    skor = {
        kode: hitung_skor_kompetensi(kode, daftar_nilai, master.pemetaan, kegiatan_valid, param)
        for kode in sorted(master.kompetensi_dipakai())
    }
    s_k = {k: v.skor_gabungan for k, v in skor.items()}
    hasil = urutkan_hasil([
        hitung_kecocokan(jr, master.job_role[jr], f, s_k, param) for jr, f in master.frekuensi.items()
    ])
    return ProfilTalenta(skor, hasil, hitung_skor_peminatan(hasil), peringatan)


if __name__ == "__main__":  # contoh pemakaian: python bobot_potensi.py seed.json
    import sys

    seed_path = sys.argv[1] if len(sys.argv) > 1 else Path(__file__).with_name("PotenSI_Seed_Master_Data.json")
    master = MasterData.dari_seed(seed_path, sks={k: 3 for k in MasterData.dari_seed(seed_path).sks})
    profil = hitung_profil(
        master,
        nilai=[("MK-BD", "AB", True), ("MK-DWBI", "B", True), ("MK-DM", "A", True), ("MK-ALPRO", "B", True)],
        kegiatan=[
            Kegiatan(1, "MAGANG", 5, "diverifikasi",
                     (Tag("HS-DAT", "utama"), Tag("HS-VIS", "pendukung"), Tag("SS-ANL", "utama"))),
        ],
    )
    print("Contoh (SKS dimisalkan 3):")
    for h in profil.hasil_job_role[:3]:
        print(f"  {h.peringkat}. {h.kode_job_role:10} V={h.v:.3f} layak={h.layak} "
              f"terpenuhi={h.kompetensi_terpenuhi}/{h.jumlah_kompetensi}")
    for p in profil.skor_peminatan:
        print(f"  {p.peringkat}. {p.kode_peminatan:4} skor={p.skor:.3f}")
