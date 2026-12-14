<?php

namespace Database\Seeders\Support;

/**
 * Spesifikasi deklaratif murni (tanpa akses DB) untuk tahap dan cabang siklus hidup Permohonan–Pengadaan.
 * Seluruh status, ref_type, tipe_dokumen, approval, dan notifikasi diselaraskan dengan LifecycleOracleTest.
 */
final class LifecycleSpec
{
    public const STAGE_P1 = 'P1';

    public const STAGE_P1B = 'P1B';

    public const STAGE_P2 = 'P2';

    public const STAGE_P2_TOLAK = 'P2_TOLAK';

    public const STAGE_P3 = 'P3';

    public const STAGE_P3_TOLAK = 'P3_TOLAK';

    public const STAGE_G1 = 'G1';

    public const STAGE_G2 = 'G2';

    public const STAGE_G2_TOLAK_REVISI = 'G2_TOLAK_REVISI';

    public const STAGE_G3 = 'G3';

    public const STAGE_G3_TOLAK = 'G3_TOLAK';

    public const STAGE_G4 = 'G4';

    public const STAGE_G5 = 'G5';

    public const STAGE_G6 = 'G6';

    public const STAGE_G7_REVISI = 'G7_REVISI';

    public const STAGE_G7 = 'G7';

    public const STAGE_G7_KEUANGAN = 'G7_KEUANGAN';

    public const STAGE_G8 = 'G8';

    /**
     * Urutan tahap linier permohonan sampai siap dipaketkan PPBJ.
     *
     * @return list<string>
     */
    public static function permohonanHappyStages(): array
    {
        return [
            self::STAGE_P1,
            self::STAGE_P1B,
            self::STAGE_P2,
            self::STAGE_P3,
        ];
    }

    /**
     * Urutan tahap linier pengadaan penuh (G1..G7_KEUANGAN + G8).
     *
     * @return list<string>
     */
    public static function pengadaanHappyStages(): array
    {
        return [
            self::STAGE_G1,
            self::STAGE_G2,
            self::STAGE_G3,
            self::STAGE_G4,
            self::STAGE_G5,
            self::STAGE_G6,
            self::STAGE_G7,
            self::STAGE_G7_KEUANGAN,
            self::STAGE_G8,
        ];
    }

    /**
     * Definisi metadata setiap tahap kanonik.
     *
     * @return array<string, array{
     *     entity: string,
     *     from: ?string,
     *     to: string,
     *     actorRole: string,
     *     approval: ?array{table: string, tahap: string, keputusan: string},
     *     documents: list<array{ref_type: string, tipe_dokumen: string, ext: string, mime: string}>,
     *     notifications: list<array{judul: string, role: string}>,
     *     creates: list<string>
     * }>
     */
    public static function stages(): array
    {
        return [
            self::STAGE_P1 => [
                'entity' => 'permohonan',
                'from' => null,
                'to' => 'diajukan',
                'actorRole' => 'Pemohon',
                'approval' => null,
                'documents' => [
                    ['ref_type' => 'permohonan', 'tipe_dokumen' => 'surat_permohonan', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Permohonan Baru Perlu Diverifikasi', 'role' => 'Perencanaan'],
                    ['judul' => 'Permohonan Baru', 'role' => 'Bidang 2'],
                    ['judul' => 'Permohonan Baru Masuk', 'role' => 'PPBJ'],
                    ['judul' => 'Permohonan Berhasil Diajukan', 'role' => 'Pemohon'],
                ],
                'creates' => ['permohonan'],
            ],
            self::STAGE_P1B => [
                'entity' => 'permohonan',
                'from' => 'diajukan',
                'to' => 'diteruskan',
                'actorRole' => 'Perencanaan',
                'approval' => ['table' => 'approval_permohonan', 'tahap' => 'PERENCANAAN', 'keputusan' => 'disetujui'],
                'documents' => [],
                'notifications' => [
                    ['judul' => 'Permohonan Menunggu Persetujuan Bidang 2', 'role' => 'Bidang 2'],
                    ['judul' => 'Dokumen Turunan Menunggu Persetujuan PPK', 'role' => 'PPK'],
                    ['judul' => 'Status Permohonan Diperbarui', 'role' => 'Pemohon'],
                ],
                'creates' => ['permohonan_mak'],
            ],
            self::STAGE_P2 => [
                'entity' => 'permohonan',
                'from' => 'diteruskan',
                'to' => 'diteruskan',
                'actorRole' => 'PPK',
                'approval' => ['table' => 'approval_permohonan', 'tahap' => 'PPK', 'keputusan' => 'disetujui'],
                'documents' => [
                    ['ref_type' => 'approval_permohonan', 'tipe_dokumen' => 'memo_persetujuan', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Permohonan Disetujui oleh PPK', 'role' => 'Pemohon'],
                ],
                'creates' => [],
            ],
            self::STAGE_P2_TOLAK => [
                'entity' => 'permohonan',
                'from' => 'diteruskan',
                'to' => 'ditolak',
                'actorRole' => 'PPK',
                'approval' => ['table' => 'approval_permohonan', 'tahap' => 'PPK', 'keputusan' => 'ditolak'],
                'documents' => [],
                'notifications' => [
                    ['judul' => 'Permohonan Ditolak oleh PPK', 'role' => 'Pemohon'],
                ],
                'creates' => [],
            ],
            self::STAGE_P3 => [
                'entity' => 'permohonan',
                'from' => 'diteruskan',
                'to' => 'disetujui',
                'actorRole' => 'Bidang 2',
                'approval' => ['table' => 'approval_permohonan', 'tahap' => 'BIDANG2', 'keputusan' => 'disetujui'],
                'documents' => [
                    ['ref_type' => 'approval_permohonan', 'tipe_dokumen' => 'memo_persetujuan', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Permohonan Siap Disusun Paket Pengadaan', 'role' => 'PPBJ'],
                ],
                'creates' => [],
            ],
            self::STAGE_P3_TOLAK => [
                'entity' => 'permohonan',
                'from' => 'diteruskan',
                'to' => 'ditolak',
                'actorRole' => 'Bidang 2',
                'approval' => ['table' => 'approval_permohonan', 'tahap' => 'BIDANG2', 'keputusan' => 'ditolak'],
                'documents' => [],
                'notifications' => [],
                'creates' => [],
            ],
            self::STAGE_G1 => [
                'entity' => 'pengadaan',
                'from' => null,
                'to' => 'menunggu_review',
                'actorRole' => 'PPBJ',
                'approval' => null,
                'documents' => [
                    ['ref_type' => 'pengadaan', 'tipe_dokumen' => 'dokumen_pengadaan', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Dokumen Pengadaan Baru Perlu Diverifikasi', 'role' => 'PP'],
                ],
                'creates' => ['pengadaan'],
            ],
            self::STAGE_G2 => [
                'entity' => 'pengadaan',
                'from' => 'menunggu_review',
                'to' => 'diteruskan',
                'actorRole' => 'PP',
                'approval' => ['table' => 'approval_pengadaan', 'tahap' => 'PP', 'keputusan' => 'disetujui'],
                'documents' => [],
                'notifications' => [
                    ['judul' => 'Pengadaan Membutuhkan Otorisasi PPK', 'role' => 'PPK'],
                ],
                'creates' => [],
            ],
            self::STAGE_G2_TOLAK_REVISI => [
                'entity' => 'pengadaan',
                'from' => 'menunggu_review',
                'to' => 'diteruskan',
                'actorRole' => 'PP',
                'approval' => ['table' => 'approval_pengadaan', 'tahap' => 'PP', 'keputusan' => 'disetujui'],
                'documents' => [
                    ['ref_type' => 'pengadaan', 'tipe_dokumen' => 'dokumen_pengadaan', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Dokumen Pengadaan Perlu Revisi (PP)', 'role' => 'PPBJ'],
                    ['judul' => 'Dokumen Pengadaan Telah Direvisi', 'role' => 'PP'],
                    ['judul' => 'Pengadaan Membutuhkan Otorisasi PPK', 'role' => 'PPK'],
                ],
                'creates' => [],
            ],
            self::STAGE_G3 => [
                'entity' => 'pengadaan',
                'from' => 'diteruskan',
                'to' => 'disetujui',
                'actorRole' => 'PPK',
                'approval' => ['table' => 'approval_pengadaan', 'tahap' => 'PPK', 'keputusan' => 'disetujui'],
                'documents' => [],
                'notifications' => [
                    ['judul' => 'Dokumen Pengadaan Disetujui PPK', 'role' => 'PPBJ'],
                ],
                'creates' => [],
            ],
            self::STAGE_G3_TOLAK => [
                'entity' => 'pengadaan',
                'from' => 'diteruskan',
                'to' => 'ditolak',
                'actorRole' => 'PPK',
                'approval' => ['table' => 'approval_pengadaan', 'tahap' => 'PPK', 'keputusan' => 'ditolak'],
                'documents' => [],
                'notifications' => [
                    ['judul' => 'Dokumen Pengadaan Ditolak PPK', 'role' => 'PPBJ'],
                ],
                'creates' => [],
            ],
            self::STAGE_G4 => [
                'entity' => 'pengadaan',
                'from' => 'disetujui',
                'to' => 'kontrak_terbit',
                'actorRole' => 'PPBJ',
                'approval' => null,
                'documents' => [
                    ['ref_type' => 'kontrak', 'tipe_dokumen' => 'surat_kontrak', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                    ['ref_type' => 'kontrak', 'tipe_dokumen' => 'spk', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Pengadaan Menunggu Dokumentasi', 'role' => 'Perlengkapan'],
                ],
                'creates' => ['kontrak', 'rencana_pembayaran', 'reminder'],
            ],
            self::STAGE_G5 => [
                'entity' => 'pengadaan',
                'from' => 'kontrak_terbit',
                'to' => 'barang_diterima',
                'actorRole' => 'Perlengkapan',
                'approval' => null,
                'documents' => [
                    ['ref_type' => 'penerimaan_barang', 'tipe_dokumen' => 'berita_acara', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                    ['ref_type' => 'penerimaan_barang', 'tipe_dokumen' => 'foto_barang', 'ext' => 'png', 'mime' => 'image/png'],
                ],
                'notifications' => [
                    ['judul' => 'Penerimaan Barang Dicatat', 'role' => 'PPBJ'],
                    ['judul' => 'Penerimaan Barang Dicatat', 'role' => 'PPK'],
                    ['judul' => 'Penerimaan Barang Dicatat', 'role' => 'Pemohon'],
                ],
                'creates' => ['penerimaan_barang'],
            ],
            self::STAGE_G6 => [
                'entity' => 'pengadaan',
                'from' => 'barang_diterima',
                'to' => 'pembayaran',
                'actorRole' => 'PPBJ',
                'approval' => null,
                'documents' => [
                    ['ref_type' => 'pembayaran', 'tipe_dokumen' => 'dokumen_tagihan', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                    ['ref_type' => 'pembayaran', 'tipe_dokumen' => 'dokumen_legalitas_vendor', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [],
                'creates' => ['pembayaran'],
            ],
            self::STAGE_G7_REVISI => [
                'entity' => 'pengadaan',
                'from' => 'pembayaran',
                'to' => 'pembayaran',
                'actorRole' => 'PPK',
                'approval' => ['table' => 'approval_pembayaran', 'tahap' => 'PPK', 'keputusan' => 'ditolak'],
                'documents' => [
                    ['ref_type' => 'pembayaran', 'tipe_dokumen' => 'dokumen_tagihan', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Dokumen Pembayaran Ditolak PPK', 'role' => 'PPBJ'],
                ],
                'creates' => [],
            ],
            self::STAGE_G7 => [
                'entity' => 'pengadaan',
                'from' => 'pembayaran',
                'to' => 'pembayaran',
                'actorRole' => 'Bidang 2',
                'approval' => ['table' => 'approval_pembayaran', 'tahap' => 'BIDANG2', 'keputusan' => 'disetujui'],
                'documents' => [
                    ['ref_type' => 'approval_pembayaran', 'tipe_dokumen' => 'memo_persetujuan_pembayaran', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Persetujuan Pembayaran dari PPK', 'role' => 'PPBJ'],
                    ['judul' => 'Persetujuan Pembayaran dari Bidang 2', 'role' => 'PPBJ'],
                ],
                'creates' => [],
            ],
            self::STAGE_G7_KEUANGAN => [
                'entity' => 'pengadaan',
                'from' => 'pembayaran',
                'to' => 'pembayaran',
                'actorRole' => 'PPBJ',
                'approval' => null,
                'documents' => [],
                'notifications' => [
                    ['judul' => 'Pembayaran Siap Diproses Keuangan', 'role' => 'Keuangan'],
                ],
                'creates' => [],
            ],
            self::STAGE_G8 => [
                'entity' => 'pengadaan',
                'from' => 'pembayaran',
                'to' => 'selesai',
                'actorRole' => 'Keuangan',
                'approval' => null,
                'documents' => [
                    ['ref_type' => 'pembayaran', 'tipe_dokumen' => 'bukti_bayar', 'ext' => 'pdf', 'mime' => 'application/pdf'],
                ],
                'notifications' => [
                    ['judul' => 'Pengadaan dan Pembayaran Selesai', 'role' => 'Pemohon'],
                    ['judul' => 'Pengadaan dan Pembayaran Selesai', 'role' => 'PPBJ'],
                    ['judul' => 'Pengadaan dan Pembayaran Selesai', 'role' => 'PPK'],
                ],
                'creates' => [],
            ],
        ];
    }
}
