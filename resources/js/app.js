// Tombol "mata" untuk menampilkan/menyembunyikan password.
// Pakai: <button type="button" data-toggle-password="id-input">...</button>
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

// Tab peminatan (role="tablist"): klik tab -> tampilkan panel yang sesuai.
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

// Area unggah KHS: tampilkan nama file + dukung drag & drop.
document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const label = zone.querySelector('[data-dropzone-label]');
    const original = label.innerHTML;

    const render = () => {
        const file = input.files[0];
        if (!file) {
            label.innerHTML = original;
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

/* =====================================================================
 * Tutup <dialog> dengan animasi (lihat dialog[data-menutup] di app.css).
 * Berlaku untuk tombol tutup, form method="dialog", Esc, dan klik area gelap.
 * ===================================================================== */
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

// Esc → tutup dengan animasi juga.
document.addEventListener('cancel', (event) => {
    if (event.target instanceof HTMLDialogElement) {
        event.preventDefault();
        tutupHalus(event.target);
    }
}, true);

// <form method="dialog"> (mis. tombol "Tutup" di popup sukses).
document.addEventListener('submit', (event) => {
    const dialog = event.target.closest('dialog');
    if (dialog && event.target.method === 'dialog') {
        event.preventDefault();
        tutupHalus(dialog);
    }
});

// Popup (<dialog data-popup>): buka otomatis saat halaman dimuat,
// tutup juga kalau pengguna klik area gelap di luar kartu.
document.querySelectorAll('dialog[data-popup]').forEach((dialog) => {
    dialog.showModal();
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) tutupHalus(dialog);
    });
});

/* =====================================================================
 * Jaga posisi scroll saat halaman dimuat ulang oleh filter dropdown
 * (select[data-auto-submit]) atau tab (a[data-jaga-scroll] / form[data-jaga-scroll]).
 * Posisi disimpan sebentar di sessionStorage, lalu dipulihkan di halaman yang sama.
 * ===================================================================== */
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

// <select data-auto-submit>: kirim form begitu pilihan berubah (mis. job role di radar dashboard).
document.addEventListener('change', (event) => {
    if (event.target.matches('select[data-auto-submit]')) {
        simpanScroll();
        event.target.form.requestSubmit();
    }
});

/* =====================================================================
 * Dropdown bertingkat: <select data-induk="id-select-induk" data-opsi-per-induk='{"1":[{"id":..,"nama":..}]}'>
 * Opsi diisi ulang setiap kali select induknya berubah (mis. Job Profile mengikuti Peminatan).
 * ===================================================================== */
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

/* =====================================================================
 * Kegiatan non-akademik (Profil Karier langkah 3)
 * ===================================================================== */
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

    // Pratinjau tabel skor: Σ skor rubrik yang dipilih per kategori, dibatasi data-maks (batas_per_kompetensi).
    // Sama dengan App\Support\SkorKegiatan; angka rubrik & batas datang dari server, bukan ditulis di sini.
    const hitungSkor = () => {
        formKegiatan.ownerDocument.querySelectorAll('[data-skor-kategori]').forEach((sel) => {
            const jumlah = blokSemua()
                .filter((b) => b.querySelector('[data-field="kategori"]').value === sel.dataset.skorKategori)
                .reduce((total, b) => total + (Number(b.querySelector('[data-field="skor"]')?.value) || 0), 0);
            const skor = Math.min(jumlah, Number(sel.dataset.maks));
            sel.textContent = `${skor}/${sel.dataset.maks}`;
        });
    };

    // Pilihan "Tingkat/capaian" mengikuti kategori (rubrik dari data-rubrik pada form).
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

    // Kondisi awal: blok yang ada error terbuka; kalau tidak ada error, hanya blok terakhir yang terbuka.
    const adaError = blokSemua().some((b) => b.hasAttribute('data-ada-error'));
    // data-semua-tertutup (resubmit): semua kegiatan lama mulai dalam bentuk ringkasan.
    const semuaTertutup = formKegiatan.hasAttribute('data-semua-tertutup');
    blokSemua().forEach((blok, i, semua) =>
        buka(blok, adaError ? blok.hasAttribute('data-ada-error') : !semuaTertutup && i === semua.length - 1),
    );
    nomori();
    hitungSkor();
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
    });
}

/* =====================================================================
 * Skill pendukung: chip + daftar centang, maks. N, skill utama tidak bisa dipilih.
 * ===================================================================== */
function siapkanPendukung(wadah) {
    const tombol = wadah.querySelector('[data-pendukung-toggle]');
    const panel = wadah.querySelector('[data-pendukung-panel]');
    const chips = wadah.querySelector('[data-chips]');
    const placeholder = wadah.querySelector('[data-placeholder]');
    const kotak = [...panel.querySelectorAll('input[type="checkbox"]')];
    const utama = document.getElementById(wadah.dataset.utama);
    const maks = Number(wadah.dataset.maks);

    const segarkan = () => {
        // Skill utama tidak boleh ikut jadi pendukung.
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

/* =====================================================================
 * Bukti kegiatan: area unggah → kartu file setelah dipilih (+ drag & drop).
 * ===================================================================== */
document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-bukti-input]')) return;
    tampilkanBukti(event.target.closest('[data-bukti]'));
});

function tampilkanBukti(wadah) {
    const file = wadah.querySelector('[data-bukti-input]').files[0];
    if (!file && wadah.hasAttribute('data-bukti-lama')) return; // tetap tampilkan file lama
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

/* =====================================================================
 * Modal <dialog data-modal>: dibuka lewat [data-buka-modal="id"],
 * pindah lewat [data-modal-ke="id"], ditutup lewat [data-tutup-modal], Esc, atau klik area gelap.
 * ===================================================================== */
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

// <dialog data-buka-otomatis>: buka saat halaman dimuat (mis. modal Tolak saat catatan belum valid).
document.querySelectorAll('dialog[data-buka-otomatis]').forEach((dialog) => dialog.showModal());

// <details data-popover>: tutup lewat tombol [data-tutup-popover] atau klik di luar.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-popover][open]').forEach((popover) => {
        if (event.target.closest('[data-tutup-popover]') || !popover.contains(event.target)) popover.open = false;
    });
});
