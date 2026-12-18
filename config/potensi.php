<?php

return [
    'kelas' => [
        'acuan_angkatan' => 2022,
        'acuan_nomor' => 46,
        'jumlah_per_angkatan' => 10,
        'kode_internasional' => 'INT',
    ],

    // Revisi registrasi: email mahasiswa wajib email SSO Telkom University.
    'domain_email_sso' => env('POTENSI_DOMAIN_EMAIL_SSO', 'student.telkomuniversity.ac.id'),

    'angkatan' => [
        'dari' => 2022,
        'sampai' => 2026,
    ],

    'bulan_mulai_semester_ganjil' => 8,

    'daftar_indeks' => ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'],

    // Rubrik MAGANG: skor 5 = ">= 3 bulan dan relevan", skor 4 = "< 3 bulan dan relevan".
    // Dipakai untuk mencocokkan pilihan tingkat/capaian dengan tanggal mulai-selesai.
    'durasi_magang' => [
        'kategori' => 'MAGANG',
        'bulan_minimal' => 3,
        'skor_minimal_terpenuhi' => 5,
        'skor_belum_terpenuhi' => 4,
    ],

    'warna_peminatan' => [
        'EISD' => '#012dfe',
        'ERP' => '#1b2a4e',
        'EDM' => '#5b7eff',
        'SAG' => '#9db2ff',
        'EIM' => '#d3dcff',
    ],
];
