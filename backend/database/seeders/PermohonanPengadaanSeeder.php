<?php

namespace Database\Seeders;

use Database\Seeders\Support\LifecycleSpec;
use Database\Seeders\Support\LifecycleWriter;
use Illuminate\Database\Seeder;

class PermohonanPengadaanSeeder extends Seeder
{
    /**
     * Daftar skenario siklus hidup Permohonan–Pengadaan S01–S20.
     *
     * @return list<array<string, mixed>>
     */
    public static function scenarios(): array
    {
        $scenarios = [
            [
                'kode' => 'S01',
                'nomor_surat' => 'PRM/2026/001',
                'judul' => 'Pengadaan Peralatan Praktikum Laboratorium TI',
                'ringkasan_tujuan' => 'Pengadaan perangkat praktikum mahasiswa semester genap.',
                'estimasi_anggaran' => 45000000,
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P1,
                'pengadaans' => [],
            ],
            [
                'kode' => 'S02',
                'nomor_surat' => 'PRM/BPMN/04B-2026',
                'judul' => 'Pengadaan Perangkat Jaringan Ruang Server',
                'ringkasan_tujuan' => 'Upgrade switch dan firewall ruang server utama.',
                'estimasi_anggaran' => 95000000,
                'mak_kode' => '521211',
                'permohonan_target' => LifecycleSpec::STAGE_P2,
                'pengadaans' => [],
            ],
            [
                'kode' => 'S03',
                'nomor_surat' => 'PRM/2026/003',
                'judul' => 'Pengadaan Proyektor Ruang Kuliah Bersama',
                'ringkasan_tujuan' => 'Penggantian proyektor kelas yang rusak.',
                'estimasi_anggaran' => 60000000,
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P2_TOLAK,
                'pengadaans' => [],
            ],
            [
                'kode' => 'S04',
                'nomor_surat' => 'PRM/BPMN/04C-2026',
                'judul' => 'Pengadaan Perangkat Multimedia Studio',
                'ringkasan_tujuan' => 'Pengadaan kamera dan pencahayaan studio konten pembelajaran.',
                'estimasi_anggaran' => 110000000,
                'mak_kode' => '521811',
                'permohonan_target' => LifecycleSpec::STAGE_P3_TOLAK,
                'pengadaans' => [],
            ],
            [
                'kode' => 'S05',
                'nomor_surat' => 'PRM-PPBJ-001',
                'judul' => 'Pengadaan Alat Ukur Laboratorium Elektronika',
                'ringkasan_tujuan' => 'Permohonan disetujui Bidang 2 dan siap dipaketkan oleh PPBJ.',
                'estimasi_anggaran' => 180000000,
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [],
            ],
            [
                'kode' => 'S06',
                'nomor_surat' => 'PRM-PPBJ-002',
                'judul' => 'Pengadaan Terpadu Infrastruktur Kampus (Multi-Level)',
                'ringkasan_tujuan' => 'Paket pengadaan multi-level termasuk revisi dokumen PP.',
                'estimasi_anggaran' => 420000000,
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '<50jt',
                        'jenis' => 'Barang',
                        'metode' => 'Non-Tender',
                        'target' => LifecycleSpec::STAGE_G1,
                        'nominal_kontrak' => 35000000,
                    ],
                    [
                        'level' => '50-200jt',
                        'jenis' => 'Barang',
                        'metode' => 'SPSE',
                        'target' => LifecycleSpec::STAGE_G2_TOLAK_REVISI,
                        'nominal_kontrak' => 135000000,
                    ],
                    [
                        'level' => '>200jt',
                        'jenis' => 'Konstruksi',
                        'metode' => 'Tender',
                        'target' => LifecycleSpec::STAGE_G1,
                        'nominal_kontrak' => 250000000,
                    ],
                ],
            ],
            [
                'kode' => 'S07',
                'nomor_surat' => 'PRM/2026/007',
                'judul' => 'Pengadaan Lisensi Perangkat Lunak Akademik',
                'ringkasan_tujuan' => 'Pembaruan lisensi perangkat lunak laboratorium komputer.',
                'estimasi_anggaran' => 125000000,
                'mak_kode' => '521211',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '50-200jt',
                        'jenis' => 'Jasa',
                        'metode' => 'SPSE',
                        'target' => LifecycleSpec::STAGE_G3,
                        'nominal_kontrak' => 120000000,
                    ],
                ],
            ],
            [
                'kode' => 'S08',
                'nomor_surat' => 'PRM/2026/008',
                'judul' => 'Pengadaan Workstation Desain Grafis',
                'ringkasan_tujuan' => 'Pengadaan komputer workstation untuk studio desain.',
                'estimasi_anggaran' => 140000000,
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '50-200jt',
                        'jenis' => 'Barang',
                        'metode' => 'Inaproc',
                        'target' => LifecycleSpec::STAGE_G4,
                        'nominal_kontrak' => 138000000,
                        'vendor_nama' => 'PT Solusi Grafika Indonesia',
                    ],
                ],
            ],
            [
                'kode' => 'S09',
                'nomor_surat' => 'PRM/2026/009',
                'judul' => 'Pengadaan Printer Laser dan Scanner Arsip',
                'ringkasan_tujuan' => 'Pengadaan perangkat cetak dan pemindai dokumen administrasi.',
                'estimasi_anggaran' => 38000000,
                'mak_kode' => '521211',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '<50jt',
                        'jenis' => 'Barang',
                        'metode' => 'Non-Tender',
                        'target' => LifecycleSpec::STAGE_G5,
                        'nominal_kontrak' => 36500000,
                        'vendor_nama' => 'CV Karya Mandiri Sejahtera',
                    ],
                ],
            ],
            [
                'kode' => 'S10',
                'nomor_surat' => 'PRM/2026/010',
                'judul' => 'Pengadaan Sistem Absensi Biometrik Gedung Kuliah',
                'ringkasan_tujuan' => 'Implementasi perangkat absensi dan integrasi presensi.',
                'estimasi_anggaran' => 98000000,
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '50-200jt',
                        'jenis' => 'Barang',
                        'metode' => 'SPSE',
                        'target' => LifecycleSpec::STAGE_G6,
                        'nominal_kontrak' => 95000000,
                        'vendor_nama' => 'PT Digital Presensi Nusantara',
                    ],
                ],
            ],
            [
                'kode' => 'S11',
                'nomor_surat' => 'PRM/2026/011',
                'judul' => 'Pengadaan Jasa Pemeliharaan AC Gedung Administrasi',
                'ringkasan_tujuan' => 'Perawatan berkala sistem pendingin gedung utama.',
                'estimasi_anggaran' => 88000000,
                'mak_kode' => '521811',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '50-200jt',
                        'jenis' => 'Jasa',
                        'metode' => 'SPSE',
                        'target' => LifecycleSpec::STAGE_G7_REVISI,
                        'nominal_kontrak' => 86000000,
                        'vendor_nama' => 'PT Sejuk Teknik Abadi',
                    ],
                ],
            ],
            [
                'kode' => 'S12',
                'nomor_surat' => 'PRM/2026/012',
                'judul' => 'Pengadaan Meubelair Ruang Rapat Pimpinan',
                'ringkasan_tujuan' => 'Pengadaan meja konferensi dan kursi ergonomis ruang rapat.',
                'estimasi_anggaran' => 115000000,
                'mak_kode' => '536111',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '50-200jt',
                        'jenis' => 'Barang',
                        'metode' => 'Inaproc',
                        'target' => LifecycleSpec::STAGE_G7_KEUANGAN,
                        'nominal_kontrak' => 112000000,
                        'vendor_nama' => 'PT Interior Karya Persada',
                    ],
                ],
            ],
            [
                'kode' => 'S13',
                'nomor_surat' => 'PRM-PPBJ-005',
                'judul' => 'Pengadaan Bahan Habis Pakai Laboratorium Kimia',
                'ringkasan_tujuan' => 'Pengadaan reagen dan perlengkapan praktikum kimia dasar.',
                'estimasi_anggaran' => 42000000,
                'mak_kode' => '521211',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '<50jt',
                        'jenis' => 'Barang',
                        'metode' => 'Non-Tender',
                        'target' => LifecycleSpec::STAGE_G8,
                        'keuangan_submits' => 1,
                        'nominal_kontrak' => 40500000,
                        'vendor_nama' => 'PT Kimia Analitika Pratama',
                    ],
                ],
            ],
            [
                'kode' => 'S14',
                'nomor_surat' => 'PRM-PPBJ-004',
                'judul' => 'Pengadaan Server & Storage Pusat Data Kampus',
                'ringkasan_tujuan' => 'Pengadaan infrastruktur server utama dengan 3 bukti bayar Keuangan.',
                'estimasi_anggaran' => 260000000,
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '>200jt',
                        'jenis' => 'Barang',
                        'metode' => 'Tender',
                        'target' => LifecycleSpec::STAGE_G8,
                        'keuangan_submits' => 3,
                        'nominal_kontrak' => 250000000,
                        'vendor_nama' => 'PT Data Center Nusantara',
                    ],
                ],
            ],
        ];

        for ($i = 1; $i <= 6; $i++) {
            $kodeNum = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $scenarios[] = [
                'kode' => 'S'.(14 + $i),
                'nomor_surat' => "PRM/KEU/2026/{$kodeNum}",
                'judul' => "Pengadaan Antrean Keuangan #{$kodeNum}",
                'ringkasan_tujuan' => "Paket pengadaan siap bayar di antrean Keuangan nomor {$kodeNum}.",
                'estimasi_anggaran' => 75000000 + ($i * 5000000),
                'mak_kode' => '532111',
                'permohonan_target' => LifecycleSpec::STAGE_P3,
                'pengadaans' => [
                    [
                        'level' => '50-200jt',
                        'jenis' => 'Barang',
                        'metode' => 'SPSE',
                        'target' => LifecycleSpec::STAGE_G7_KEUANGAN,
                        'nominal_kontrak' => 72000000 + ($i * 5000000),
                        'vendor_nama' => "PT Vendor Keuangan {$kodeNum}",
                    ],
                ],
            ];
        }

        return $scenarios;
    }

    /**
     * Mengisi skenario permohonan-pengadaan lengkap beserta jejak siklus hidupnya.
     */
    public function run(): void
    {
        $writer = new LifecycleWriter;

        foreach (self::scenarios() as $scenario) {
            $writer->run($scenario);
        }
    }
}
