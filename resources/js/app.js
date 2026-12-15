document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-toggle-password]');
    if (!button) return;

    const input = document.getElementById(button.dataset.togglePassword);
    if (!input) return;

    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
});

document.addEventListener('click', (event) => {
    const tab = event.target.closest('[role="tab"]');
    if (!tab) return;

    const tablist = tab.closest('[role="tablist"]');
    tablist.querySelectorAll('[role="tab"]').forEach((other) => {
        const selected = other === tab;
        other.setAttribute('aria-selected', String(selected));
        document.getElementById(other.getAttribute('aria-controls'))?.classList.toggle('hidden', !selected);
    });
});

document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const label = zone.querySelector('[data-dropzone-label]');
    const original = label.innerHTML;

    const render = () => {
        const file = input.files[0];
        if (!file) {
            label.innerHTML = original;
            label.classList.remove('font-medium', 'text-gray-900');
            return;
        }
        label.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(1)} MB`;
        label.classList.add('font-medium', 'text-gray-900');
    };

    input.addEventListener('change', render);
    zone.addEventListener('dragover', (event) => {
        event.preventDefault();
        zone.dataset.drag = '';
    });
    zone.addEventListener('dragleave', () => delete zone.dataset.drag);
    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        delete zone.dataset.drag;
        if (event.dataTransfer.files.length) {
            input.files = event.dataTransfer.files;
            render();
        }
    });
});

document.getElementById('angkatan')?.addEventListener('change', (event) => {
    const kelas = document.getElementById('kelas');
    if (!kelas) return;

    const daftar = JSON.parse(kelas.dataset.kelasPerAngkatan)[event.target.value] ?? [];

    kelas.innerHTML = '';
    kelas.add(new Option(daftar.length ? 'Pilih kelas' : 'Pilih angkatan dulu', '', true, true));
    kelas.options[0].disabled = true;
    daftar.forEach((nama) => kelas.add(new Option(nama, nama)));
    kelas.disabled = daftar.length === 0;
});

const geraknyaDikurangi = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function tutupHalus(dialog) {
    if (!dialog.open || dialog.hasAttribute('data-menutup')) return;
    if (geraknyaDikurangi()) {
        dialog.close();
        return;
    }
    dialog.setAttribute('data-menutup', '');
    dialog.addEventListener('animationend', () => {
        dialog.removeAttribute('data-menutup');
        dialog.close();
    }, { once: true });
}

document.addEventListener('cancel', (event) => {
    if (event.target instanceof HTMLDialogElement) {
        event.preventDefault();
        tutupHalus(event.target);
    }
}, true);

document.addEventListener('submit', (event) => {
    const dialog = event.target.closest('dialog');
    if (dialog && event.target.method === 'dialog') {
        event.preventDefault();
        tutupHalus(dialog);
    }
});

document.querySelectorAll('dialog[data-popup]').forEach((dialog) => {
    dialog.showModal();
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) tutupHalus(dialog);
    });
});

const KUNCI_SCROLL = 'potensi:scroll';

function simpanScroll() {
    sessionStorage.setItem(KUNCI_SCROLL, JSON.stringify({ path: location.pathname, y: window.scrollY }));
}

(() => {
    const tersimpan = JSON.parse(sessionStorage.getItem(KUNCI_SCROLL) || 'null');
    sessionStorage.removeItem(KUNCI_SCROLL);
    if (tersimpan && tersimpan.path === location.pathname) {
        history.scrollRestoration = 'manual';
        window.scrollTo({ top: tersimpan.y, behavior: 'instant' });
    }
})();

document.addEventListener('click', (event) => {
    if (event.target.closest('a[data-jaga-scroll]')) simpanScroll();
});

document.addEventListener('submit', (event) => {
    if (event.target.matches('form[data-jaga-scroll]')) simpanScroll();
});

document.addEventListener('change', (event) => {
    if (event.target.matches('select[data-auto-submit]')) {
        simpanScroll();
        event.target.form.requestSubmit();
    }
});

// Catatan persiapan UAT no. 9: angka besar di dashboard menghitung naik dari 0 (format id-ID: 1.234 atau 12,5%).
const hitungNaik = (el) => {
    const teks = el.textContent.trim();
    const cocok = teks.match(/^(\d{1,3}(?:\.\d{3})*|\d+)(?:,(\d+))?(.*)$/);
    if (!cocok) return;
    const desimal = cocok[2]?.length ?? 0;
    const target = Number(`${cocok[1].replaceAll('.', '')}.${cocok[2] ?? 0}`);
    if (!target) return;
    const format = new Intl.NumberFormat('id-ID', { minimumFractionDigits: desimal, maximumFractionDigits: desimal });
    const mulai = performance.now();
    const durasi = 900;
    const langkah = (t) => {
        const p = Math.min(1, (t - mulai) / durasi);
        el.textContent = format.format(target * (1 - (1 - p) ** 3)) + cocok[3];
        if (p < 1) requestAnimationFrame(langkah);
    };
    requestAnimationFrame(langkah);
};

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-hitung]').forEach(hitungNaik);
}

// Tooltip grafik: sorot, fokus, atau ketuk elemen ber-data-tip. Baris pertama jadi judul (tebal).
const tooltip = document.createElement('div');
tooltip.className = 'tooltip-grafik';
tooltip.setAttribute('role', 'tooltip');
document.body.append(tooltip);
let sumberTip = null;

const tampilkanTip = (el) => {
    sumberTip = el;
    tooltip.replaceChildren();
    if (el.dataset.tipWarna) {
        const titik = document.createElement('span');
        titik.className = 'titik-warna';
        titik.style.background = el.dataset.tipWarna;
        tooltip.append(titik);
    }
    tooltip.append(el.dataset.tip);
    const kotak = el.getBoundingClientRect();
    const lebar = 120;
    tooltip.style.left = `${Math.min(Math.max(kotak.left + kotak.width / 2, lebar), window.innerWidth - lebar)}px`;
    tooltip.style.top = `${kotak.top}px`;
    tooltip.dataset.tampil = '';
};
const sembunyikanTip = () => {
    sumberTip = null;
    delete tooltip.dataset.tampil;
};

document.addEventListener('pointerover', (e) => {
    const el = e.target.closest?.('[data-tip]');
    if (el) tampilkanTip(el);
    else if (sumberTip && e.pointerType === 'mouse') sembunyikanTip();
});
document.addEventListener('pointerout', (e) => {
    if (e.pointerType === 'mouse' && sumberTip && !sumberTip.contains(e.relatedTarget)) sembunyikanTip();
});
document.addEventListener('focusin', (e) => {
    const el = e.target.closest?.('[data-tip]');
    el ? tampilkanTip(el) : sembunyikanTip();
});
document.addEventListener('focusout', sembunyikanTip);
window.addEventListener('scroll', sembunyikanTip, { passive: true });

// KHS lama tetap dipakai; kotak unggah baru hanya muncul setelah "Ganti file".
document.querySelector('[data-ganti-khs]')?.addEventListener('click', () => {
    document.querySelector('[data-khs-lama]').classList.add('hidden');
    document.querySelector('[data-khs-baru]').classList.remove('hidden');
    document.getElementById('khs').click();
});
document.querySelector('[data-batal-ganti-khs]')?.addEventListener('click', () => {
    const input = document.getElementById('khs');
    input.value = '';
    input.dispatchEvent(new Event('change', { bubbles: true }));
    document.querySelector('[data-khs-baru]').classList.add('hidden');
    document.querySelector('[data-khs-lama]').classList.remove('hidden');
});

// Foto profil: langsung kirim begitu file dipilih.
document.addEventListener('change', (event) => {
    if (event.target.matches('input[type="file"][data-kirim-saat-dipilih]') && event.target.files.length) {
        event.target.form.requestSubmit();
    }
});

document.querySelectorAll('[data-form-akademik]').forEach((wadah) => {
    const skala = JSON.parse(wadah.dataset.skalaIndeks || '{}');
    const ipk = wadah.querySelector('[data-ipk]');
    const sksTotal = wadah.querySelector('[data-sks-total]');
    const khsWajib = wadah.querySelector('[data-khs-wajib]');

    const hitung = () => {
        let mutu = 0;
        let sks = 0;
        wadah.querySelectorAll('select[data-sks]').forEach((pilih) => {
            if (!pilih.value || !(pilih.value in skala)) return;
            const bobot = Number(pilih.dataset.sks) || 0;
            mutu += skala[pilih.value] * bobot;
            sks += bobot;
        });
        ipk.value = sks > 0 ? (mutu / sks).toFixed(2) : '';
        if (sksTotal) sksTotal.value = sks > 0 ? `${sks} SKS` : '';
        khsWajib?.classList.toggle('hidden', sks === 0);
    };

    wadah.addEventListener('change', (event) => {
        if (event.target.matches('select[data-sks]')) hitung();
    });
    hitung();
});

document.querySelectorAll('select[data-induk]').forEach((anak) => {
    const induk = document.getElementById(anak.dataset.induk);
    const opsiPerInduk = JSON.parse(anak.dataset.opsiPerInduk);

    induk?.addEventListener('change', () => {
        const opsi = opsiPerInduk[induk.value] ?? [];
        anak.innerHTML = '';
        const placeholder = new Option(opsi.length ? anak.dataset.placeholder : anak.dataset.placeholderKosong, '', true, true);
        placeholder.disabled = true;
        anak.add(placeholder);
        opsi.forEach((o) => anak.add(new Option(o.nama, o.id)));
        anak.disabled = opsi.length === 0;
    });
});

const formKegiatan = document.querySelector('[data-form-kegiatan]');

if (formKegiatan) {
    const daftar = formKegiatan.querySelector('[data-daftar-kegiatan]');
    const template = formKegiatan.querySelector('[data-template-kegiatan]');
    const pesanKosong = formKegiatan.querySelector('[data-kegiatan-kosong]');
    const blokSemua = () => [...daftar.querySelectorAll('[data-kegiatan]')];
    const bulan = new Intl.DateTimeFormat('id-ID', { month: 'short', year: 'numeric' });

    const ringkas = (blok) => {
        const nilai = (f) => blok.querySelector(`[data-field="${f}"]`);
        const kategori = nilai('kategori');
        const labelKategori = kategori.value ? kategori.selectedOptions[0].textContent.trim() : '';
        const tanggal = nilai('tanggal_mulai').value ? bulan.format(new Date(nilai('tanggal_mulai').value)) : '';
        const adaBukti = blok.querySelector('[data-bukti-input]').files.length > 0 || blok.querySelector('[data-bukti]').hasAttribute('data-bukti-lama');

        blok.querySelector('[data-ringkasan-judul]').textContent = nilai('nama').value || 'Kegiatan tanpa nama';
        blok.querySelector('[data-ringkasan-meta]').textContent = [labelKategori, nilai('penyelenggara').value, tanggal, adaBukti ? '1 bukti terunggah' : 'belum ada bukti']
            .filter(Boolean)
            .join(' · ');
    };

    const buka = (blok, terbuka) => {
        blok.querySelector('[data-editor]').classList.toggle('hidden', !terbuka);
        blok.querySelector('[data-ringkasan]').classList.toggle('hidden', terbuka);
        blok.querySelector('[data-ringkasan]').classList.toggle('flex', !terbuka);
        if (!terbuka) ringkas(blok);
    };

    const nomori = () => {
        blokSemua().forEach((blok, i) => {
            blok.querySelectorAll('[data-nomor]').forEach((el) => (el.textContent = i + 1));
            blok.querySelector('[data-judul-editor]').textContent = `Kegiatan ${i + 1}`;
        });
        pesanKosong.classList.toggle('hidden', blokSemua().length > 0);
    };

    const hitungSkor = () => {
        formKegiatan.ownerDocument.querySelectorAll('[data-skor-kategori]').forEach((sel) => {
            const jumlah = blokSemua()
                .filter((b) => b.querySelector('[data-field="kategori"]').value === sel.dataset.skorKategori)
                .reduce((total, b) => total + (Number(b.querySelector('[data-field="skor"]')?.value) || 0), 0);
            const skor = Math.min(jumlah, Number(sel.dataset.maks));
            sel.textContent = `${skor}/${sel.dataset.maks}`;
        });
    };

    const rubrik = JSON.parse(formKegiatan.dataset.rubrik || '{}');
    const isiRubrik = (blok) => {
        const kategori = blok.querySelector('[data-field="kategori"]').value;
        const pilihan = blok.querySelector('[data-field="skor"]');
        if (!pilihan) return;
        const opsi = rubrik[kategori] ?? [];
        pilihan.innerHTML = '';
        pilihan.add(new Option(opsi.length ? 'Pilih tingkat/capaian' : 'Pilih kategori dulu', '', true, true));
        opsi.forEach((o) => pilihan.add(new Option(o.nama, o.id)));
        pilihan.disabled = opsi.length === 0;
    };

    // Petunjuk durasi magang: cocokkan tanggal mulai-selesai dengan tingkat yang dipilih (aturan sama dengan server).
    const cekDurasi = (blok) => {
        const info = blok.querySelector('[data-durasi-magang]');
        if (!info) return;
        const aturan = JSON.parse(info.dataset.aturan);
        const nilai = (f) => blok.querySelector(`[data-field="${f}"]`)?.value;
        const [mulai, selesai] = [nilai('tanggal_mulai'), nilai('tanggal_selesai')];

        if (nilai('kategori') !== aturan.kategori || !mulai) {
            info.classList.add('hidden');
            return;
        }

        info.classList.remove('hidden');
        info.classList.remove('text-red-600');
        if (!selesai) {
            info.textContent = 'Isi tanggal selesai supaya durasi magang bisa dicek.';
            return;
        }

        const a = new Date(`${mulai}T00:00:00`);
        const b = new Date(`${selesai}T00:00:00`);
        if (b < a) {
            info.classList.add('hidden');
            return;
        }

        const batas = new Date(a);
        const hari = batas.getDate();
        batas.setDate(1);
        batas.setMonth(batas.getMonth() + aturan.bulan_minimal);
        batas.setDate(Math.min(hari, new Date(batas.getFullYear(), batas.getMonth() + 1, 0).getDate()));
        const terpenuhi = b >= batas;

        let bulan = (b.getFullYear() - a.getFullYear()) * 12 + (b.getMonth() - a.getMonth());
        if (b.getDate() < a.getDate()) bulan -= 1;
        const titik = new Date(a);
        titik.setMonth(titik.getMonth() + bulan);
        const sisaHari = Math.round((b - titik) / 86400000);
        const label = [bulan ? `${bulan} bulan` : '', sisaHari ? `${sisaHari} hari` : ''].filter(Boolean).join(' ') || '0 hari';

        const skor = Number(nilai('skor'));
        const salah =
            (skor === aturan.skor_minimal_terpenuhi && !terpenuhi) || (skor === aturan.skor_belum_terpenuhi && terpenuhi);
        info.textContent = salah
            ? `Durasi magang ${label}: tidak sesuai dengan tingkat yang dipilih. Pilih "${terpenuhi ? '>=' : '<'} ${aturan.bulan_minimal} bulan".`
            : `Durasi magang ${label} (${terpenuhi ? '>=' : '<'} ${aturan.bulan_minimal} bulan).`;
        info.classList.toggle('text-red-600', salah);
    };

    const adaError = blokSemua().some((b) => b.hasAttribute('data-ada-error'));
    const semuaTertutup = formKegiatan.hasAttribute('data-semua-tertutup');
    blokSemua().forEach((blok, i, semua) =>
        buka(blok, adaError ? blok.hasAttribute('data-ada-error') : !semuaTertutup && i === semua.length - 1),
    );
    nomori();
    hitungSkor();
    blokSemua().forEach(cekDurasi);
    daftar.querySelectorAll('[data-pendukung]').forEach(siapkanPendukung);

    formKegiatan.querySelector('[data-tambah-kegiatan]').addEventListener('click', () => {
        blokSemua().forEach((b) => buka(b, false));
        const key = `k${Date.now()}`;
        const html = template.innerHTML.replaceAll('__KEY__', key);
        daftar.insertAdjacentHTML('beforeend', html);
        const baru = daftar.lastElementChild;
        buka(baru, true);
        baru.querySelectorAll('[data-pendukung]').forEach(siapkanPendukung);
        nomori();
        baru.querySelector('[data-field="kategori"]').focus();
    });

    formKegiatan.addEventListener('click', (event) => {
        const blok = event.target.closest('[data-kegiatan]');
        if (!blok) return;

        if (event.target.closest('[data-edit-kegiatan]')) {
            blokSemua().forEach((b) => buka(b, b === blok));
        }

        if (event.target.closest('[data-selesai-kegiatan]')) {
            buka(blok, false);
        }

        if (event.target.closest('[data-hapus-kegiatan]')) {
            const nama = blok.querySelector('[data-field="nama"]').value;
            if (!confirm(`Hapus ${nama ? `"${nama}"` : 'kegiatan ini'}?`)) return;
            blok.remove();
            nomori();
            hitungSkor();
        }
    });

    formKegiatan.addEventListener('change', (event) => {
        if (event.target.matches('[data-field="kategori"]')) {
            isiRubrik(event.target.closest('[data-kegiatan]'));
            hitungSkor();
        }
        if (event.target.matches('[data-field="skor"]')) hitungSkor();
        if (event.target.matches('[data-field="kategori"], [data-field="skor"], [data-field^="tanggal_"]')) {
            cekDurasi(event.target.closest('[data-kegiatan]'));
        }
    });
}

function siapkanPendukung(wadah) {
    const tombol = wadah.querySelector('[data-pendukung-toggle]');
    const panel = wadah.querySelector('[data-pendukung-panel]');
    const chips = wadah.querySelector('[data-chips]');
    const placeholder = wadah.querySelector('[data-placeholder]');
    const kotak = [...panel.querySelectorAll('input[type="checkbox"]')];
    const utama = document.getElementById(wadah.dataset.utama);
    const maks = Number(wadah.dataset.maks);

    const segarkan = () => {
        kotak.forEach((k) => {
            if (k.value === utama?.value) k.checked = false;
        });
        const dipilih = kotak.filter((k) => k.checked);
        kotak.forEach((k) => (k.disabled = k.value === utama?.value || (!k.checked && dipilih.length >= maks)));

        chips.innerHTML = '';
        dipilih.forEach((k) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-surface px-2 py-1 text-xs tracking-[-0.01em] text-ink';
            chip.textContent = k.dataset.nama;
            const hapus = document.createElement('span');
            hapus.setAttribute('role', 'button');
            hapus.setAttribute('aria-label', `Hapus ${k.dataset.nama}`);
            hapus.dataset.hapusChip = k.value;
            hapus.innerHTML = '<img src="/images/icons/close-circle.svg" alt="" width="12" height="12">';
            chip.append(hapus);
            chips.append(chip);
        });
        placeholder.classList.toggle('hidden', dipilih.length > 0);
    };

    const tampil = (terbuka) => {
        panel.classList.toggle('hidden', !terbuka);
        tombol.setAttribute('aria-expanded', String(terbuka));
    };

    tombol.addEventListener('click', (event) => {
        const chipHapus = event.target.closest('[data-hapus-chip]');
        if (chipHapus) {
            kotak.find((k) => k.value === chipHapus.dataset.hapusChip).checked = false;
            segarkan();
            return;
        }
        tampil(panel.classList.contains('hidden'));
    });
    panel.addEventListener('change', segarkan);
    utama?.addEventListener('change', segarkan);
    document.addEventListener('click', (event) => {
        if (!wadah.contains(event.target)) tampil(false);
    });
    wadah.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            tampil(false);
            tombol.focus();
        }
    });

    segarkan();
}

document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-bukti-input]')) return;
    tampilkanBukti(event.target.closest('[data-bukti]'));
});

function tampilkanBukti(wadah) {
    const file = wadah.querySelector('[data-bukti-input]').files[0];
    if (!file && wadah.hasAttribute('data-bukti-lama')) return;
    wadah.querySelector('[data-bukti-kosong]').classList.toggle('hidden', !!file);
    const terisi = wadah.querySelector('[data-bukti-terisi]');
    terisi.classList.toggle('hidden', !file);
    terisi.classList.toggle('flex', !!file);
    if (file) {
        wadah.querySelector('[data-bukti-nama]').textContent = file.name;
        wadah.querySelector('[data-bukti-ukuran]').textContent = `${(file.size / 1024 / 1024).toFixed(1).replace('.', ',')} MB`;
    }
}

['dragover', 'dragleave', 'drop'].forEach((jenis) => {
    document.addEventListener(jenis, (event) => {
        const zona = event.target.closest?.('[data-bukti-kosong]');
        if (!zona) return;
        event.preventDefault();
        if (jenis === 'dragover') zona.dataset.drag = '';
        else delete zona.dataset.drag;
        if (jenis === 'drop' && event.dataTransfer.files.length) {
            const wadah = zona.closest('[data-bukti]');
            wadah.querySelector('[data-bukti-input]').files = event.dataTransfer.files;
            tampilkanBukti(wadah);
        }
    });
});

document.addEventListener('click', (event) => {
    const buka = event.target.closest('[data-buka-modal]');
    if (buka) {
        document.getElementById(buka.dataset.bukaModal)?.showModal();
        return;
    }

    const modal = event.target.closest('dialog[data-modal]');
    if (!modal) return;

    const ke = event.target.closest('[data-modal-ke]');
    if (ke) {
        modal.close();
        document.getElementById(ke.dataset.modalKe)?.showModal();
    } else if (event.target.closest('[data-tutup-modal]') || event.target === modal) {
        tutupHalus(modal);
    }
});

document.querySelectorAll('dialog[data-buka-otomatis]').forEach((dialog) => dialog.showModal());

document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-popover][open]').forEach((popover) => {
        if (event.target.closest('[data-tutup-popover]') || !popover.contains(event.target)) popover.open = false;
    });
});
