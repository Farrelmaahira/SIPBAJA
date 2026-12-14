<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\Kontrak;
use App\Models\Pembayaran;
use App\Models\Pengadaan;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembayaranService
{
    public function __construct(
        protected NotificationService $notificationService,
        protected DokumenService $dokumenService,
    ) {}

    public function canEditKontrak(Pengadaan $pengadaan): bool
    {
        $pengadaan->loadMissing('Penerimaan');
        $isBarangDiterima = $pengadaan->Penerimaan !== null
            || in_array($pengadaan->status, ['barang_diterima', 'selesai'], true);

        return in_array($pengadaan->status, ['disetujui', 'siap_spk', 'kontrak_terbit', 'berjalan'], true)
            && ! $isBarangDiterima;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, ?UploadedFile>  $multiDokumen
     */
    public function simpanAtauPerbaruiKontrak(
        Pengadaan $pengadaan,
        array $data,
        ?UploadedFile $fileDokumen,
        User $user,
        array $multiDokumen = []
    ): Kontrak {
        $isBarangDiterima = $pengadaan->Penerimaan !== null
            || in_array($pengadaan->status, ['barang_diterima', 'selesai'], true);

        if ($isBarangDiterima) {
            throw ValidationException::withMessages([
                'status' => 'Data kontrak dan vendor telah dikunci karena barang telah diterima oleh Perlengkapan.',
            ]);
        }

        return DB::transaction(function () use ($pengadaan, $data, $fileDokumen, $user, $multiDokumen) {
            $kontrak = Kontrak::firstOrNew(['pengadaan_id' => $pengadaan->id]);
            $kontrak->tipe = $data['tipe'] ?? ($kontrak->tipe ?: 'SPK');
            $kontrak->nomor = $data['nomor'] ?? ($kontrak->nomor ?: ('PENGADAAN-'.$pengadaan->id));
            $kontrak->tanggal = $data['tanggal'] ?? ($kontrak->tanggal ?: now()->toDateString());
            $kontrak->vendor_nama = $data['vendor_nama'];
            $kontrak->nominal_kontrak = $data['nominal_kontrak'];
            $kontrakBaru = ! $kontrak->exists;
            $kontrak->save();

            $tanggalReminder = $data['tanggal_reminder'];
            $tanggalJatuhTempo = $data['tanggal_jatuh_tempo'] ?? $tanggalReminder;

            $rencana = $kontrak->RencanaPembayaran()->firstOrNew([]);
            $rencana->nominal_rencana = $data['nominal_kontrak'];
            $rencana->tanggal_jatuh_tempo = $tanggalJatuhTempo;
            $rencana->status = $rencana->status ?: 'menunggu';
            $rencana->created_at = $rencana->created_at ?: now();
            $rencana->save();

            $reminder = $rencana->Reminders()->firstOrNew(['jenis' => 'pembayaran']);
            $reminder->tanggal_reminder = $tanggalReminder;
            $reminder->dibuat_oleh = $user->id;
            $reminder->save();

            if ($kontrakBaru) {
                $judul = $pengadaan->Permohonan?->judul ?: 'Pengadaan Barang & Jasa';
                $this->notificationService->sendToRole(
                    roles: 'Perlengkapan',
                    judul: 'Pengadaan Menunggu Dokumentasi',
                    pesan: sprintf('Paket PGD-%04d (%s) menunggu unggahan BAST dan dokumentasi barang.', $pengadaan->id, $judul),
                    refType: 'pengadaan',
                    refId: $pengadaan->id,
                );
            }

            $saveDoc = function (UploadedFile $file, string $tipeDokumen) use ($kontrak, $user): void {
                $namaHash = $file->hashName();
                $file->storeAs('dokumen/kontrak', $namaHash, 'local');

                $versiBaru = ((int) Dokumen::where('ref_type', 'kontrak')
                    ->where('ref_id', $kontrak->id)
                    ->where('tipe_dokumen', $tipeDokumen)
                    ->max('versi')) + 1;

                Dokumen::create([
                    'ref_type' => 'kontrak',
                    'ref_id' => $kontrak->id,
                    'tipe_dokumen' => $tipeDokumen,
                    'versi' => $versiBaru > 0 ? $versiBaru : 1,
                    'nama_asli' => $file->getClientOriginalName(),
                    'nama_hash' => $namaHash,
                    'ukuran_bytes' => $file->getSize(),
                    'mime_type' => $file->getClientMimeType() ?: 'application/pdf',
                    'uploaded_by' => $user->id,
                ]);
            };

            if ($fileDokumen) {
                $saveDoc($fileDokumen, 'dokumen_kontrak');
            }

            $mapDocs = [
                'dokumen_surat_kontrak' => 'surat_kontrak',
                'dokumen_spk' => 'spk',
                'dokumen_surat_pemesanan' => 'surat_pemesanan',
                'dokumen_kwitansi' => 'kwitansi',
                'dokumen_invoice' => 'invoice',
            ];

            foreach ($mapDocs as $fieldKey => $docType) {
                if (isset($multiDokumen[$fieldKey]) && $multiDokumen[$fieldKey] instanceof UploadedFile) {
                    $saveDoc($multiDokumen[$fieldKey], $docType);
                }
            }

            if (in_array($pengadaan->status, ['disetujui', 'siap_spk'], true)) {
                $pengadaan->status = 'kontrak_terbit';
                $pengadaan->save();

                StatusHistory::create([
                    'ref_type' => 'pengadaan',
                    'ref_id' => $pengadaan->id,
                    'status_lama' => 'disetujui',
                    'status_baru' => 'kontrak_terbit',
                    'actor_id' => $user->id,
                    'created_at' => now(),
                ]);
            }

            return $kontrak->fresh(['RencanaPembayaran.Reminders', 'Dokumen']);
        });
    }

    /**
     * Mengambil konteks pembayaran, BAST & foto perlengkapan, serta status tagihan & legalitas vendor (FR-40 - FR-45).
     *
     * @return array<string, mixed>
     */
    public function getPembayaranContext(Pengadaan $pengadaan): array
    {
        $pengadaan->loadMissing([
            'Permohonan.Dokumen',
            'Kontrak.Dokumen',
            'Penerimaan.Dokumen',
            'Kontrak.RencanaPembayaran.Pembayaran.Dokumen',
            'Kontrak.RencanaPembayaran.Pembayaran.Approvals.Memo',
        ]);

        $penerimaan = $pengadaan->Penerimaan;
        $bastDoc = null;
        $fotoDocs = [];

        if ($penerimaan) {
            foreach ($penerimaan->Dokumen as $doc) {
                $docItem = $this->formatPembayaranDokumenItem($pengadaan->id, $doc);

                if (in_array($doc->tipe_dokumen, ['berita_acara', 'surat_tanda_terima', 'bast'])) {
                    $bastDoc = $docItem;
                } elseif ($doc->tipe_dokumen === 'foto_barang' || str_starts_with((string) $doc->mime_type, 'image/')) {
                    $fotoDocs[] = $docItem;
                }
            }
        }

        $rencana = $pengadaan->Kontrak?->RencanaPembayaran?->first();
        $pembayaran = $rencana?->Pembayaran;

        $dokumenTagihan = null;
        $dokumenLegalitas = null;

        if ($pembayaran) {
            foreach ($pembayaran->Dokumen->sortBy('id') as $pDoc) {
                $pDocItem = $this->formatPembayaranDokumenItem($pengadaan->id, $pDoc);

                if ($pDoc->tipe_dokumen === 'dokumen_tagihan') {
                    $dokumenTagihan = $pDocItem;
                } elseif ($pDoc->tipe_dokumen === 'dokumen_legalitas_vendor') {
                    $dokumenLegalitas = $pDocItem;
                }
            }
        }

        $approvalPpk = null;
        $approvalBidang2 = null;
        $ppkApproved = false;
        $bidang2Approved = false;

        if ($pembayaran) {
            $currentRevisi = (int) ($pembayaran->revisi_ke ?? 0);
            foreach ($pembayaran->Approvals as $appr) {
                if ((int) ($appr->revisi_ke ?? 0) !== $currentRevisi) {
                    continue;
                }
                $apprData = [
                    'id' => (int) $appr->id,
                    'tahap' => $appr->tahap,
                    'keputusan' => $appr->keputusan,
                    'alasan' => $appr->alasan,
                    'memo' => $appr->Memo ? [
                        'id' => (int) $appr->Memo->id,
                        'nama_asli' => $appr->Memo->nama_asli,
                        'url' => route('api.ppbj.pengadaan.dokumen.download', [
                            'pengadaanId' => $pengadaan->id,
                            'dokumenId' => $appr->Memo->id,
                        ]).'?disposition=inline',
                    ] : null,
                ];

                if ($appr->tahap === 'PPK') {
                    $approvalPpk = $apprData;
                    if ($appr->keputusan === 'disetujui' && $appr->Memo) {
                        $ppkApproved = true;
                    }
                } elseif ($appr->tahap === 'BIDANG2') {
                    $approvalBidang2 = $apprData;
                    if ($appr->keputusan === 'disetujui' && $appr->Memo) {
                        $bidang2Approved = true;
                    }
                }
            }
        }

        $bothMemosApproved = $ppkApproved && $bidang2Approved;
        $isLocked = ($pembayaran?->status === 'selesai' || $pengadaan->status === 'selesai');
        $hasPerlengkapanDocs = $bastDoc !== null && count($fotoDocs) > 0;

        $canUploadTagihan = $hasPerlengkapanDocs && ! $bothMemosApproved && ! $isLocked;
        $canUploadLegalitas = $bothMemosApproved && ! $isLocked;
        $isForwardedToKeuangan = in_array($pembayaran?->status, ['menunggu_keuangan', 'siap_bayar', 'selesai'], true);
        $canForwardToKeuangan = $bothMemosApproved && ! $isLocked && ! $isForwardedToKeuangan;

        return [
            'penerimaan' => $penerimaan ? [
                'id' => (int) $penerimaan->id,
                'tanggal_terima' => $penerimaan->tanggal_terima ? Carbon::parse($penerimaan->tanggal_terima)->toIso8601String() : null,
                'catatan' => $penerimaan->catatan,
                'status_kondisi' => 'lengkap_sesuai',
                'bast_dokumen' => $bastDoc,
                'foto_barang' => $fotoDocs,
            ] : null,
            'pembayaran' => $pembayaran ? [
                'id' => (int) $pembayaran->id,
                'status' => $pembayaran->status,
                'nominal' => (int) $pembayaran->nominal,
                'tanggal_bayar' => $pembayaran->tanggal_bayar ? Carbon::parse($pembayaran->tanggal_bayar)->toIso8601String() : null,
                'revisi_ke' => (int) ($pembayaran->revisi_ke ?? 0),
            ] : null,
            'dokumen_tagihan' => $dokumenTagihan,
            'approvals' => [
                'ppk' => $approvalPpk,
                'bidang2' => $approvalBidang2,
            ],
            'can_upload_tagihan' => $canUploadTagihan,
            'can_upload_legalitas' => $canUploadLegalitas,
            'can_forward_to_keuangan' => $canForwardToKeuangan,
            'is_forwarded_to_keuangan' => $isForwardedToKeuangan,
            'dokumen_legalitas' => $dokumenLegalitas,
            'is_locked' => $isLocked,
            'dokumen_riwayat' => [
                'permohonan' => $pengadaan->Permohonan ? [
                    'id' => (int) $pengadaan->Permohonan->id,
                    'nomor_surat' => $pengadaan->Permohonan->nomor_surat,
                    'judul' => $pengadaan->Permohonan->judul,
                    'dokumen' => $pengadaan->Permohonan->Dokumen->map(
                        fn (Dokumen $d): array => $this->formatPembayaranDokumenItem($pengadaan->id, $d)
                    )->values()->all(),
                ] : null,
                'kontrak' => $pengadaan->Kontrak ? [
                    'id' => (int) $pengadaan->Kontrak->id,
                    'tipe' => $pengadaan->Kontrak->tipe,
                    'nomor' => $pengadaan->Kontrak->nomor,
                    'vendor_nama' => $pengadaan->Kontrak->vendor_nama,
                    'nominal_kontrak' => (int) $pengadaan->Kontrak->nominal_kontrak,
                    'dokumen' => $pengadaan->Kontrak->Dokumen->map(
                        fn (Dokumen $d): array => $this->formatPembayaranDokumenItem($pengadaan->id, $d)
                    )->values()->all(),
                ] : null,
            ],
        ];
    }

    /**
     * Upload / Re-upload dokumen tagihan pembayaran oleh PPBJ (FR-41, FR-42).
     *
     * @return array<string, mixed>
     */
    public function uploadDokumenTagihan(Pengadaan $pengadaan, UploadedFile $file, ?float $nominal, ?string $catatan, User $actor): array
    {
        $context = $this->getPembayaranContext($pengadaan);

        if (! $context['can_upload_tagihan']) {
            $hasPerlengkapanDocs = ($context['penerimaan']['bast_dokumen'] ?? null) !== null
                && count($context['penerimaan']['foto_barang'] ?? []) > 0;

            throw ValidationException::withMessages([
                'dokumen_tagihan' => ! $hasPerlengkapanDocs
                    ? 'Fitur pembayaran baru aktif setelah bagian Perlengkapan mengunggah Dokumen Berita Acara Serah Terima (BAST) dan Dokumentasi Foto Barang.'
                    : 'Dokumen tagihan tidak dapat diunggah ulang karena telah mendapatkan persetujuan final (memo) dari PPK dan Bidang 2.',
            ]);
        }

        return DB::transaction(function () use ($pengadaan, $file, $nominal, $catatan, $actor) {
            $kontrak = $pengadaan->Kontrak;
            if (! $kontrak) {
                throw new \RuntimeException('Pengadaan belum memiliki kontrak/SPK aktif.');
            }

            $rencana = $kontrak->RencanaPembayaran()->firstOrCreate(
                [],
                [
                    'nominal_rencana' => $nominal ?: ($kontrak->nominal_kontrak ?: 0),
                    'tanggal_jatuh_tempo' => now()->addDays(14),
                    'status' => 'belum_lunas',
                ]
            );

            $pembayaran = Pembayaran::firstOrNew(['rencana_pembayaran_id' => $rencana->id]);
            $isRevisi = $pembayaran->exists && in_array($pembayaran->status, ['perlu_revisi', 'ditolak'], true);
            $pembayaran->nominal = $nominal ?: ($pembayaran->nominal ?: ($kontrak->nominal_kontrak ?: 0));
            $pembayaran->status = 'menunggu_persetujuan';
            if ($isRevisi) {
                $pembayaran->revisi_ke = ((int) $pembayaran->revisi_ke) + 1;
            }
            $pembayaran->save();

            $doc = $this->dokumenService->simpanDokumen(
                file: $file,
                actor: $actor,
                refType: 'pembayaran',
                refId: $pembayaran->id,
                tipeDokumen: 'dokumen_tagihan',
                folder: 'dokumen/pembayaran/tagihan',
                field: 'tagihan'
            );

            $statusSebelumnya = $pengadaan->status;
            $pengadaan->status = 'pembayaran';
            $pengadaan->save();

            StatusHistory::create([
                'ref_type' => 'pengadaan',
                'ref_id' => $pengadaan->id,
                'status_lama' => $statusSebelumnya,
                'status_baru' => 'pembayaran',
                'actor_id' => $actor->id,
                'catatan' => $catatan ?: 'PPBJ mengunggah dokumen tagihan/pembayaran termin',
                'created_at' => now(),
            ]);

            return [
                'pembayaran' => $pembayaran->fresh(['Dokumen', 'Approvals']),
                'dokumen' => $doc,
            ];
        });
    }

    /**
     * Upload / Re-upload dokumen legalitas vendor oleh PPBJ (FR-43, FR-44, FR-45).
     *
     * @return array<string, mixed>
     */
    public function uploadLegalitasVendor(Pengadaan $pengadaan, UploadedFile $file, User $actor): array
    {
        $context = $this->getPembayaranContext($pengadaan);

        if (! $context['can_upload_legalitas']) {
            throw ValidationException::withMessages([
                'dokumen_legalitas' => 'Dokumen legalitas vendor sudah dikunci karena proses pencairan dana telah diselesaikan oleh pihak Keuangan.',
            ]);
        }

        return DB::transaction(function () use ($pengadaan, $file, $actor) {
            $kontrak = $pengadaan->Kontrak;
            if (! $kontrak) {
                throw new \RuntimeException('Pengadaan belum memiliki kontrak/SPK aktif.');
            }

            $rencana = $kontrak->RencanaPembayaran()->firstOrCreate(
                [],
                [
                    'nominal_rencana' => $kontrak->nominal_kontrak ?: 0,
                    'tanggal_jatuh_tempo' => now()->addDays(14),
                    'status' => 'belum_lunas',
                ]
            );

            $pembayaran = Pembayaran::firstOrCreate(
                ['rencana_pembayaran_id' => $rencana->id],
                [
                    'nominal' => $kontrak->nominal_kontrak ?: 0,
                    'status' => 'menunggu_persetujuan',
                    'revisi_ke' => 0,
                ]
            );

            $doc = $this->dokumenService->simpanDokumen(
                file: $file,
                actor: $actor,
                refType: 'pembayaran',
                refId: $pembayaran->id,
                tipeDokumen: 'dokumen_legalitas_vendor',
                folder: 'dokumen/pembayaran/legalitas',
                field: 'legalitas'
            );

            // Jika pembayaran sudah disetujui kedua pihak, tandai siap_bayar
            if ($pembayaran->status === 'disetujui') {
                $pembayaran->status = 'siap_bayar';
                $pembayaran->save();
            }

            StatusHistory::create([
                'ref_type' => 'pengadaan',
                'ref_id' => $pengadaan->id,
                'status_lama' => $pengadaan->status,
                'status_baru' => $pengadaan->status,
                'actor_id' => $actor->id,
                'catatan' => 'PPBJ mengunggah dokumen legalitas vendor untuk verifikasi pencairan dana',
                'created_at' => now(),
            ]);

            return [
                'pembayaran' => $pembayaran->fresh(['Dokumen', 'Approvals']),
                'dokumen' => $doc,
            ];
        });
    }

    /**
     * Meneruskan pembayaran yang sudah disetujui PPK & Bidang 2 ke Keuangan.
     *
     * @return array<string, mixed>
     */
    public function teruskanPembayaranKeKeuangan(Pengadaan $pengadaan, User $actor): array
    {
        $context = $this->getPembayaranContext($pengadaan);

        if (! $context['can_forward_to_keuangan']) {
            $msg = $context['is_forwarded_to_keuangan']
                ? 'Pembayaran sudah diteruskan ke bagian Keuangan.'
                : 'Pembayaran hanya dapat diteruskan ke Keuangan setelah disetujui oleh PPK dan Bidang 2.';

            throw ValidationException::withMessages([
                'pembayaran' => $msg,
            ]);
        }

        return DB::transaction(function () use ($pengadaan, $actor) {
            $pembayaran = $pengadaan->Kontrak?->RencanaPembayaran?->first()?->Pembayaran;
            if (! $pembayaran) {
                throw new \RuntimeException('Data pembayaran tidak ditemukan.');
            }

            $pembayaran->status = 'menunggu_keuangan';
            $pembayaran->save();

            StatusHistory::create([
                'ref_type' => 'pengadaan',
                'ref_id' => $pengadaan->id,
                'status_lama' => $pengadaan->status,
                'status_baru' => $pengadaan->status,
                'actor_id' => $actor->id,
                'catatan' => 'PPBJ meneruskan dokumen pembayaran ke bagian Keuangan untuk pencairan dana',
                'created_at' => now(),
            ]);

            $judul = $pengadaan->Permohonan?->judul ?? 'Pengadaan';
            $nomor = $pengadaan->Kontrak?->nomor ?? "PGD-{$pengadaan->id}";
            $this->notificationService->sendToRole(
                roles: 'Keuangan',
                judul: 'Pembayaran Siap Diproses Keuangan',
                pesan: "Pembayaran untuk paket {$nomor} ({$judul}) telah diteruskan oleh PPBJ ke bagian Keuangan.",
                refType: 'pengadaan',
                refId: $pengadaan->id,
            );

            return [
                'pembayaran' => $pembayaran->fresh(['Dokumen', 'Approvals']),
            ];
        });
    }

    /**
     * @return array{id: int, nama_asli: string, tipe_dokumen: string, mime_type: string|null, ukuran_bytes: int, url: string}
     */
    private function formatPembayaranDokumenItem(int $pengadaanId, Dokumen $doc): array
    {
        return [
            'id' => (int) $doc->id,
            'nama_asli' => $doc->nama_asli,
            'tipe_dokumen' => $doc->tipe_dokumen,
            'mime_type' => $doc->mime_type,
            'ukuran_bytes' => (int) $doc->ukuran_bytes,
            'url' => route('api.ppbj.pengadaan.dokumen.download', [
                'pengadaanId' => $pengadaanId,
                'dokumenId' => $doc->id,
            ]).'?disposition=inline',
        ];
    }
}
