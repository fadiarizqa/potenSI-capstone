<?php

namespace Database\Seeders;

use App\Models\JobProfile;
use App\Models\Peminatan;
use App\Models\Skill;
use Illuminate\Database\Seeder;

/**
 * Data master untuk Profil Karier: daftar hard skill, soft skill, dan job profile per peminatan.
 * Aman dijalankan berulang kali (pakai updateOrCreate). Jalankan setelah MasterDataSeeder.
 */
class ProfilKarierSeeder extends Seeder
{
    private const HARD_SKILL = [
        'Pemrograman & Scripting',
        'Pengembangan Web & API',
        'Algoritma & Struktur Data',
        'Desain Perangkat Lunak (OOP, design patterns)',
        'Basis Data & SQL',
        'Cloud & Sistem Terdistribusi',
        'SDLC, CI/CD & Version Control',
        'Testing & Debugging',
        'Analisis Data',
        'Visualisasi Data & Business Intelligence',
        'Statistik & Eksperimen (A/B test)',
        'Pemodelan Data & Data Warehouse',
        'Pipeline Data & ETL',
        'Big Data & Streaming (Hadoop, Spark, Kafka)',
        'Arsitektur Solusi & Data',
        'Infrastruktur TI (jaringan, storage, OS)',
        'AI/ML & AI Tools',
        'Manajemen Proyek/Program',
        'Analisis Kebutuhan & Requirement',
        'Perbaikan & Otomasi Proses Bisnis',
        'Dokumentasi Teknis',
        'Desain UX/Interaksi (termasuk design thinking)',
        'Prototyping & Design Tools',
        'Jaringan komputer (routing, switching, TCP/IP, WAN, wireless)',
        'Keamanan siber & kontrol keamanan (arsitektur keamanan, firewall, IAM, hardening)',
        'Deteksi, respons insiden & forensik (SIEM, analisis ancaman)',
        'Operasi TI, monitoring & troubleshooting',
        'Infrastructure as Code & otomasi infrastruktur',
        'Tata kelola TI (COBIT, ITIL, kebijakan & standar TI)',
        'Manajemen risiko & kontrol TI',
        'Kepatuhan regulasi & standar',
        'Audit TI & pengujian kontrol',
        'Arsitektur enterprise & strategi TI (TOGAF, roadmap)',
        'Sistem enterprise: implementasi & konfigurasi ERP/CRM/WMS',
        'Integrasi sistem, API & migrasi data',
        'Proses akuntansi & keuangan',
        'Logistik, gudang & supply chain',
        'Pelatihan & dukungan pengguna',
    ];

    private const SOFT_SKILL = [
        'Systems thinking (WEF)',
        'Motivation and self-awareness (WEF)',
        'Teaching and mentoring (WEF)',
        'Service orientation and customer service (WEF)',
        'Resource management and operations (WEF)',
        'Analytical thinking',
        'Creative thinking',
        'Resilience, flexibility and agility',
        'Curiosity and lifelong learning',
        'Dependability and attention to detail',
        'Leadership and social influence',
        'Empathy and active listening',
        'Komunikasi',
    ];

    /** kode peminatan => daftar job profile */
    private const JOB_PROFILE = [
        'EISD' => ['Software Engineer', 'IT Project Manager', 'Product Designer'],
        'SAG' => ['IT Governance', 'Enterprise Architecture', 'IT Auditor'],
        'ERP' => ['Functional Consultant', 'Technical Consultant', 'SCM/Logistic Officer'],
        'EDM' => ['Data Analyst', 'Data Architect', 'Data Engineer'],
        'EIM' => ['Network Engineer', 'Cybersecurity Engineer', 'Cloud Computing Engineer'],
    ];

    public function run(): void
    {
        foreach ([Skill::HARD => self::HARD_SKILL, Skill::SOFT => self::SOFT_SKILL] as $jenis => $daftar) {
            foreach ($daftar as $i => $nama) {
                Skill::updateOrCreate(['jenis' => $jenis, 'nama' => $nama], ['urutan' => $i + 1]);
            }
        }

        foreach (self::JOB_PROFILE as $kode => $daftar) {
            $peminatan = Peminatan::where('kode', $kode)->firstOrFail();
            foreach ($daftar as $i => $nama) {
                JobProfile::updateOrCreate(['peminatan_id' => $peminatan->id, 'nama' => $nama], ['urutan' => $i + 1]);
            }
        }
    }
}
