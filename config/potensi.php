<?php

return [

    
    'kelas' => [
        'acuan_angkatan' => 2022,   // angkatan 2022 ...
        'acuan_nomor' => 46,        // ... = SI-46
        'jumlah_per_angkatan' => 4,
],

    /*
    | Rentang pilihan "Angkatan" di form registrasi (ditampilkan dari yang terbaru).
    */
    'angkatan' => [
        'dari' => 2022,
        'sampai' => 2026,
    ],

    /*
    | Bulan dimulainya semester ganjil (8 = Agustus). Dipakai untuk menghitung
    | semester berjalan mahasiswa, sehingga mata kuliah yang belum waktunya
    | diambil otomatis dinonaktifkan di registrasi langkah 2.
    */
    'bulan_mulai_semester_ganjil' => 8,

    /*
    | Pilihan indeks nilai yang bisa dipilih mahasiswa di registrasi langkah 2.
    */
    'daftar_indeks' => ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'],

    /*
    | Batas ukuran file KHS & bukti kegiatan (KB). dokumen.ukuran_file juga disimpan dalam KB.
    */
    'dokumen_maks_kb' => 5120, // 5 MB

    /*
    | Warna tiap peminatan di grafik Dashboard Prodi (dari Figma).
    */
    'warna_peminatan' => [
        'EISD' => '#012dfe',
        'ERP' => '#1b2a4e',
        'EDM' => '#5b7eff',
        'SAG' => '#9db2ff',
        'EIM' => '#d3dcff',
    ],

];
