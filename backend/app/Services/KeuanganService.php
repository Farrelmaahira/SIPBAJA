<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\Kontrak;
use App\Models\Pembayaran;
use App\Models\Pengadaan;
use App\Models\RencanaPembayaran;
use App\Models\StatusHistory;
use App\Models\User;
use App\Support\RoleStatusMapper;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KeuanganService
{
    /**
     * Mengambil data agregasi dan daftar pengadaan menunggu pembayaran untuk Dashboard Keuangan.
     *
     * @return array{
     *     summary: array{total_menunggu_pembayaran: int},
     *     pengadaan_menunggu_pembayaran: array<int, array{
     *         id: int,
     *         nomor_pengadaan: string,
     *         nomor_permohonan: string,
     *         judul: string,
     *         diajukan_oleh: string,
     *         nilai_pengajuan: int,
     *         status: string,
     *         status_label: string
     *     }>
     * }
     */
    public function getDashboardData(): array
    {
        // 1. Prioritaskan query Pembayaran yang siap diproses / menunggu Keuangan
        $pembayaranQuery = Pembayaran::with([
            'Rencana.Kontrak.Pengadaan.Permohonan.Unit',
        ])->whereIn('status', [
            'menunggu_keuangan', 'disetujui', 'menunggu_ppk', 'menunggu_bidang2', 'menunggu_persetujuan',
        ]);

        $totalPembayaran = (clone $pembayaranQuery)->count();
        if ($totalPembayaran > 0) {
            $dbPembayaran = (clone $pembayaranQuery)->orderBy('id', 'asc')->limit(10)->get();

            $mappedItems = $dbPembayaran->map(function (Pembayaran $item): array {
                $kontrak = $item->Rencana?->Kontrak;
                $pengadaan = $kontrak?->Pengadaan;
                $permohonan = $pengadaan?->Permohonan;

                $nomorKontrak = $kontrak?->nomor ?: sprintf('%05d-FF-11', $pengadaan?->id ?: $item->id);
                $nomorPermohonan = $permohonan?->nomor_surat
                    ? 'Permohonan '.$permohonan->nomor_surat
                    : '-';

                return [
                    'id' => $pengadaan?->id ?: $item->id,
                    'nomor_pengadaan' => $nomorKontrak,
                    'nomor_permohonan' => $nomorPermohonan,
                    'judul' => $permohonan?->judul ?? 'Pengadaan Barang & Jasa',
                    'diajukan_oleh' => $permohonan?->Unit?->nama ?? '-',
                    'nilai_pengajuan' => (int) ($item->nominal ?: ($pengadaan?->nominal ?? 0)),
                    'status' => 'menunggu_input',
                    'status_label' => 'Menunggu Input',
                ];
            })->values()->all();

            return [
                'summary' => [
                    'total_menunggu_pembayaran' => $totalPembayaran,
                ],
                'pengadaan_menunggu_pembayaran' => $mappedItems,
            ];
        }

        // 2. Jika tidak ada Pembayaran khusus, periksa Pengadaan berkontrak yang belum selesai
        $pengadaanQuery = Pengadaan::with(['Permohonan.Unit', 'Kontrak'])
            ->whereHas('Kontrak')
            ->whereNotIn('status', ['selesai', 'ditolak', 'batal']);

        $totalPengadaan = (clone $pengadaanQuery)->count();
        $dbPengadaan = $totalPengadaan > 0
            ? (clone $pengadaanQuery)->orderBy('id', 'asc')->limit(10)->get()
            : collect();

        $mappedItems = $dbPengadaan->map(function (Pengadaan $item): array {
            $nomorKontrak = $item->Kontrak?->nomor ?: sprintf('%05d-FF-11', $item->id);
            $nomorPermohonan = $item->Permohonan?->nomor_surat
                ? 'Permohonan '.$item->Permohonan->nomor_surat
                : '-';

            return [
                'id' => $item->id,
                'nomor_pengadaan' => $nomorKontrak,
                'nomor_permohonan' => $nomorPermohonan,
                'judul' => $item->Permohonan?->judul ?? 'Pengadaan Barang & Jasa',
                'diajukan_oleh' => $item->Permohonan?->Unit?->nama ?? '-',
                'nilai_pengajuan' => (int) ($item->nominal ?: ($item->Permohonan?->estimasi_anggaran ?? 0)),
                'status' => 'menunggu_input',
                'status_label' => 'Menunggu Input',
            ];
        })->values()->all();

        return [
            'summary' => [
                'total_menunggu_pembayaran' => $totalPengadaan,
            ],
            'pengadaan_menunggu_pembayaran' => $mappedItems,
        ];
    }

    /**
     * Mengambil daftar paket pengadaan yang ditangani Keuangan dengan paginasi, pencarian, dan filter status.
     *
     * @param  array{search?: string, q?: string, status?: string|array<int, string>, statuses?: array<int, string>, bulan?: int|string|null, tahun?: int|string|null}  $filters
     */
    public function getPengadaanList(array $filters = [], int $page = 1, int $perPage = 10): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        $rawStatuses = $filters['statuses'] ?? $filters['status'] ?? [];
        $statuses = is_array($rawStatuses) ? $rawStatuses : ($rawStatuses !== '' ? explode(',', (string) $rawStatuses) : []);
        $statuses = array_values(array_filter(array_map('trim', $statuses)));

        $query = Pengadaan::with([
            'Permohonan.Unit',
            'Kontrak.RencanaPembayaran.Pembayaran',
        ])
            ->whereHas('Kontrak')
            ->whereNotIn('status', ['ditolak', 'batal']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('Kontrak', fn ($k) => $k->whereLike('nomor', "%{$search}%", caseSensitive: false))
                    ->orWhereHas('Permohonan', fn ($p) => $p->whereLike('judul', "%{$search}%", caseSensitive: false)->orWhereLike('nomor_surat', "%{$search}%", caseSensitive: false))
                    ->orWhereHas('Permohonan.Unit', fn ($u) => $u->whereLike('nama', "%{$search}%", caseSensitive: false));
            });
        }

        if ($statuses !== []) {
            RoleStatusMapper::applyPengadaanFilter($query, 'Keuangan', $statuses);
        }

        if (! empty($filters['bulan']) && is_numeric($filters['bulan'])) {
            $query->whereMonth('created_at', (int) $filters['bulan']);
        }

        if (! empty($filters['tahun']) && is_numeric($filters['tahun'])) {
            $query->whereYear('created_at', (int) $filters['tahun']);
        }

        $paginator = $query->orderBy('id', 'asc')->paginate($perPage, ['*'], 'page', $page);

        return $paginator->through(function (Pengadaan $item): array {
            $kontrak = $item->Kontrak;
            $permohonan = $item->Permohonan;
            $pembayaran = $kontrak?->RencanaPembayaran?->first()?->Pembayaran;

            $mapped = RoleStatusMapper::mapPengadaan('Keuangan', $item);
            $nomorKontrak = $kontrak?->nomor ?: sprintf('%05d-FF-11', $item->id);
            $nomorPermohonan = $permohonan?->nomor_surat
                ? 'Permohonan '.$permohonan->nomor_surat
                : '-';

            return [
                'id' => $item->id,
                'nomor_pengadaan' => $nomorKontrak,
                'nomor_permohonan' => $nomorPermohonan,
                'judul' => $permohonan?->judul ?? 'Pengadaan Barang & Jasa',
                'diajukan_oleh' => $permohonan?->Unit?->nama ?? '-',
                'nilai_pengajuan' => (int) ($pembayaran?->nominal ?: ($item->nominal ?: ($permohonan?->estimasi_anggaran ?? 0))),
                'status' => $mapped['status'],
                'status_label' => $mapped['status_label'],
            ];
        });
    }

    /**
     * Mengambil data detail pengadaan untuk role Keuangan.
     *
     * @return array<string, mixed>
     */
    public function getPengadaanDetail(int|string $id): array
    {
        $dbItem = Pengadaan::with([
            'Permohonan.Unit',
            'Permohonan.Creator',
            'Permohonan.PermohonanMak.Mak.Ppk',
            'PermohonanMak.Mak.Ppk',
            'Jenis',
            'Metode',
            'Level',
            'Ppk',
            'Kontrak.RencanaPembayaran.Pembayaran.Dokumen',
            'Kontrak.Dokumen',
            'Penerimaan.Dokumen',
            'Dokumen',
            'Approvals.Actor.role',
        ])->findOrFail($id);

        $kontrak = $dbItem->Kontrak;
        $permohonan = $dbItem->Permohonan;
        $rencana = $kontrak?->RencanaPembayaran?->first();
        $pembayaran = $rencana?->Pembayaran;

        $isSelesai = $dbItem->status === 'selesai' || $pembayaran?->status === 'selesai';
        $nomorPengadaan = $kontrak?->nomor ?: sprintf('PGD-%s-%04d', now()->format('Y'), $dbItem->id);
        $nomorPermohonan = $permohonan?->nomor_surat ?: '-';
        $judulPengadaan = $permohonan?->judul ?: 'Pengadaan Barang & Jasa';
        $unitNama = $permohonan?->Unit?->nama ?: '-';
        $vendorNama = $kontrak?->vendor_nama ?: '-';

        $nominalEstimasi = (int) ($permohonan?->estimasi_anggaran ?? 0);
        $biayaRiil = (int) ($kontrak?->nominal_kontrak ?: ($pembayaran?->nominal ?: ($dbItem->nominal ?? 0)));

        $tglPengajuanIso = $permohonan?->created_at?->toIso8601String();
        $tglPengingatIso = $rencana?->tanggal_jatuh_tempo
            ? Carbon::parse($rencana->tanggal_jatuh_tempo)->toIso8601String()
            : null;

        // 1. Dokumen Permohonan dari Database
        $dokumenPermohonan = [];
        $dbPermohonanDocs = $permohonan
            ? Dokumen::where('ref_type', 'permohonan')->where('ref_id', $permohonan->id)->orderBy('id', 'asc')->get()
            : collect();

        foreach ($dbPermohonanDocs as $doc) {
            $tipeLower = strtolower($doc->tipe_dokumen ?? '');
            $label = match ($tipeLower) {
                'surat_permohonan', 'permohonan' => 'Surat Permohonan',
                'memo_permohonan_bidang2', 'memo_bidang2', 'memo_persetujuan_bidang2' => 'Memo Permohonan Bidang 2',
                'memo_permohonan_ppk', 'memo_ppk', 'memo_persetujuan_ppk' => 'Memo Permohonan PPK',
                default => ucwords(str_replace('_', ' ', $doc->tipe_dokumen ?? 'Dokumen Permohonan')),
            };
            $dokumenPermohonan[] = [
                'id' => $doc->id,
                'tipe' => $label,
                'kategori' => 'permohonan',
                'nama' => $doc->nama_asli,
                'ukuran' => $this->formatBytes((int) ($doc->ukuran_bytes ?? 0)),
                'ukuran_bytes' => (int) ($doc->ukuran_bytes ?? 0),
                'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$doc->id}",
                'is_image' => str_starts_with($doc->mime_type ?? '', 'image/'),
            ];
        }

        // 2. Dokumen Pengadaan dari Database
        $dokumenPengadaan = [];
        $dbPengadaanDocs = Dokumen::where('ref_type', 'pengadaan')
            ->where('ref_id', $dbItem->id)
            ->whereIn('tipe_dokumen', ['dokumen_pengadaan', 'pengadaan'])
            ->orderBy('id', 'asc')
            ->get();

        foreach ($dbPengadaanDocs as $doc) {
            $dokumenPengadaan[] = [
                'id' => $doc->id,
                'tipe' => 'Dokumen Pengadaan',
                'kategori' => 'pengadaan',
                'nama' => $doc->nama_asli,
                'ukuran' => $this->formatBytes((int) ($doc->ukuran_bytes ?? 0)),
                'ukuran_bytes' => (int) ($doc->ukuran_bytes ?? 0),
                'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$doc->id}",
                'is_image' => str_starts_with($doc->mime_type ?? '', 'image/'),
            ];
        }

        // 3. Dokumen Pembelian dari Database
        $dokumenPembelian = [];
        $dbPembelianDocs = $kontrak
            ? Dokumen::where('ref_type', 'kontrak')
                ->where('ref_id', $kontrak->id)
                ->whereIn('tipe_dokumen', ['kontrak', 'surat_kontrak', 'spk', 'kwitansi', 'invoice', 'surat_pembelian', 'dokumen_kontrak', 'faktur'])
                ->orderBy('id', 'asc')
                ->get()
            : collect();

        foreach ($dbPembelianDocs as $kDoc) {
            $tipeLower = strtolower($kDoc->tipe_dokumen ?? '');
            $label = match ($tipeLower) {
                'kontrak', 'surat_kontrak', 'dokumen_kontrak' => 'Surat Kontrak',
                'spk' => 'SPK',
                'kwitansi' => 'Kwitansi',
                'invoice', 'faktur' => 'Invoice',
                'surat_pembelian' => 'Surat Pembelian',
                default => ucwords(str_replace('_', ' ', $tipeLower)),
            };
            $dokumenPembelian[] = [
                'id' => $kDoc->id,
                'tipe' => $label,
                'kategori' => 'pembelian',
                'nama' => $kDoc->nama_asli,
                'ukuran' => $this->formatBytes((int) ($kDoc->ukuran_bytes ?? 0)),
                'ukuran_bytes' => (int) ($kDoc->ukuran_bytes ?? 0),
                'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$kDoc->id}",
                'is_image' => str_starts_with($kDoc->mime_type ?? '', 'image/'),
            ];
        }

        // 4. Dokumen Pembayaran dari Database (Tagihan + Memo Persetujuan Pembayaran Bidang 2 & PPK)
        $dokumenPembayaran = [];
        $seenPembayaranDocIds = [];

        $dbPembayaranDocs = $pembayaran
            ? Dokumen::where('ref_type', 'pembayaran')
                ->where('ref_id', $pembayaran->id)
                ->whereNotIn('tipe_dokumen', ['bukti_bayar', 'dokumen_legalitas_vendor'])
                ->orderBy('id', 'asc')
                ->get()
            : collect();

        foreach ($dbPembayaranDocs as $doc) {
            $seenPembayaranDocIds[] = (int) $doc->id;
            $label = match (strtolower($doc->tipe_dokumen ?? '')) {
                'dokumen_pembayaran', 'dokumen_tagihan', 'pembayaran' => 'Dokumen Tagihan Pembayaran',
                'memo_persetujuan_bidang2', 'memo_pembayaran_bidang2' => 'Memo Persetujuan Pembayaran Bidang 2',
                'memo_persetujuan_ppk', 'memo_pembayaran_ppk', 'memo_persetujuan_pembayaran' => 'Memo Persetujuan Pembayaran PPK',
                default => ucwords(str_replace('_', ' ', $doc->tipe_dokumen ?? 'Dokumen Pembayaran')),
            };
            $dokumenPembayaran[] = [
                'id' => $doc->id,
                'tipe' => $label,
                'kategori' => 'pembayaran',
                'nama' => $doc->nama_asli,
                'ukuran' => $this->formatBytes((int) ($doc->ukuran_bytes ?? 0)),
                'ukuran_bytes' => (int) ($doc->ukuran_bytes ?? 0),
                'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$doc->id}",
                'is_image' => str_starts_with($doc->mime_type ?? '', 'image/'),
            ];
        }

        // Memo Persetujuan Pembayaran dari ApprovalPembayaran (tahap BIDANG2 / PPK)
        if ($pembayaran) {
            $pembayaran->loadMissing('Approvals.Memo');
            $currentRevisi = (int) ($pembayaran->revisi_ke ?? 0);
            foreach ($pembayaran->Approvals as $appr) {
                if ((int) ($appr->revisi_ke ?? 0) !== $currentRevisi) {
                    continue;
                }
                if ($appr->keputusan !== 'disetujui' || ! $appr->Memo) {
                    continue;
                }
                $memoDoc = $appr->Memo;
                if (in_array((int) $memoDoc->id, $seenPembayaranDocIds, true)) {
                    continue;
                }
                $seenPembayaranDocIds[] = (int) $memoDoc->id;
                $tahapUpper = strtoupper((string) $appr->tahap);
                $label = str_contains($tahapUpper, 'BIDANG')
                    ? 'Memo Persetujuan Pembayaran Bidang 2'
                    : 'Memo Persetujuan Pembayaran PPK';

                $dokumenPembayaran[] = [
                    'id' => $memoDoc->id,
                    'tipe' => $label,
                    'kategori' => 'pembayaran',
                    'nama' => $memoDoc->nama_asli,
                    'ukuran' => $this->formatBytes((int) ($memoDoc->ukuran_bytes ?? 0)),
                    'ukuran_bytes' => (int) ($memoDoc->ukuran_bytes ?? 0),
                    'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$memoDoc->id}",
                    'is_image' => str_starts_with($memoDoc->mime_type ?? '', 'image/'),
                ];
            }
        }

        $dbMemoPersetujuan = Dokumen::where(function ($q) use ($dbItem, $pembayaran) {
            $q->where(fn ($sub) => $sub->where('ref_type', 'pengadaan')->where('ref_id', $dbItem->id))
                ->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_pembayaran')->where('ref_id', $dbItem->id));
            if ($pembayaran) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_pembayaran')->where('ref_id', $pembayaran->id));
            }
        })
            ->whereIn('tipe_dokumen', ['memo_persetujuan_pembayaran', 'memo_persetujuan_bidang2', 'memo_persetujuan_ppk'])
            ->orderBy('id', 'asc')
            ->get();

        foreach ($dbMemoPersetujuan as $doc) {
            if (in_array((int) $doc->id, $seenPembayaranDocIds, true)) {
                continue;
            }
            $seenPembayaranDocIds[] = (int) $doc->id;
            $label = match (strtolower($doc->tipe_dokumen ?? '')) {
                'memo_persetujuan_bidang2', 'memo_pembayaran_bidang2' => 'Memo Persetujuan Pembayaran Bidang 2',
                default => 'Memo Persetujuan Pembayaran PPK',
            };
            $dokumenPembayaran[] = [
                'id' => $doc->id,
                'tipe' => $label,
                'kategori' => 'pembayaran',
                'nama' => $doc->nama_asli,
                'ukuran' => $this->formatBytes((int) ($doc->ukuran_bytes ?? 0)),
                'ukuran_bytes' => (int) ($doc->ukuran_bytes ?? 0),
                'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$doc->id}",
                'is_image' => str_starts_with($doc->mime_type ?? '', 'image/'),
            ];
        }

        // 5. Dokumen Vendor dari Database (kontrak maupun pembayaran dokumen_legalitas_vendor)
        $dokumenVendor = [];
        $dbVendorDocs = Dokumen::where(function ($q) use ($kontrak, $pembayaran) {
            if ($kontrak) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'kontrak')
                    ->where('ref_id', $kontrak->id)
                    ->whereIn('tipe_dokumen', ['legalitas', 'legalitas_vendor', 'dokumen_legalitas_vendor', 'vendor', 'akta', 'nib', 'npwp', 'siup']));
            }
            if ($pembayaran) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pembayaran')
                    ->where('ref_id', $pembayaran->id)
                    ->where('tipe_dokumen', 'dokumen_legalitas_vendor'));
            }
        })
            ->orderBy('id', 'asc')
            ->get();

        foreach ($dbVendorDocs as $kDoc) {
            $dokumenVendor[] = [
                'id' => $kDoc->id,
                'tipe' => 'Dokumen Legalitas Vendor',
                'kategori' => 'vendor',
                'nama' => $kDoc->nama_asli,
                'ukuran' => $this->formatBytes((int) ($kDoc->ukuran_bytes ?? 0)),
                'ukuran_bytes' => (int) ($kDoc->ukuran_bytes ?? 0),
                'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$kDoc->id}",
                'is_image' => str_starts_with($kDoc->mime_type ?? '', 'image/'),
            ];
        }

        $listDokumen = array_merge(
            $dokumenPermohonan,
            $dokumenPengadaan,
            $dokumenPembelian,
            $dokumenPembayaran,
            $dokumenVendor
        );

        // Verifikasi PP & Persetujuan PPK dari Database
        $ppApproval = $dbItem->Approvals?->firstWhere('tahap', 'PP');
        $ppkApproval = $dbItem->Approvals?->firstWhere('tahap', 'PPK');

        $verifikasiPpText = $ppApproval && $ppApproval->Actor
            ? 'Diverifikasi oleh PP ('.$ppApproval->Actor->nama.')'
            : 'Diverifikasi oleh PP';

        $persetujuanPpkText = 'Disetujui oleh PPK';
        if ($ppkApproval && $ppkApproval->Actor) {
            $persetujuanPpkText = 'Disetujui oleh PPK ('.$ppkApproval->Actor->nama.')';
        } elseif ($dbItem->Ppk) {
            $persetujuanPpkText = 'Disetujui oleh PPK ('.$dbItem->Ppk->nama.')';
        }

        $dokumenKategori = [
            'permohonan' => [
                'label' => 'Dokumen Permohonan',
                'deskripsi' => 'Surat Permohonan, Memo Permohonan Bidang 2, dan Memo Permohonan PPK',
                'items' => $dokumenPermohonan,
            ],
            'pengadaan' => [
                'label' => 'Dokumen Pengadaan',
                'deskripsi' => 'Dokumen Pengadaan beserta status verifikasi PP dan PPK',
                'items' => $dokumenPengadaan,
                'verifikasi_pp' => $verifikasiPpText,
                'persetujuan_ppk' => $persetujuanPpkText,
            ],
            'pembelian' => [
                'label' => 'Dokumen Pembelian',
                'deskripsi' => 'Surat Kontrak, SPK, Kwitansi, Invoice, dan Surat Pembelian (diunggah oleh PPBJ)',
                'items' => $dokumenPembelian,
            ],
            'pembayaran' => [
                'label' => 'Dokumen Pembayaran',
                'deskripsi' => 'Dokumen Pembayaran, Memo Persetujuan Bidang 2, dan Memo Persetujuan PPK',
                'items' => $dokumenPembayaran,
            ],
            'vendor' => [
                'label' => 'Dokumen Vendor',
                'deskripsi' => 'Dokumen Legalitas Vendor (diunggah oleh PPBJ)',
                'items' => $dokumenVendor,
            ],
        ];

        // Kartu Jenis MAK dari Database
        $mak = $dbItem->PermohonanMak?->Mak ?? $permohonan?->PermohonanMak?->first()?->Mak;
        $ppkMak = $mak?->Ppk ?? $dbItem->Ppk;
        $jenisMakCards = $mak ? [
            [
                'kode' => $mak->kode,
                'nama' => $mak->nama,
                'penanggung_jawab' => $ppkMak?->nama ? $ppkMak->nama.' · PPK' : 'PPK',
            ],
        ] : [];

        // Tracking Stepper 5-tahap berdasarkan status database
        $isPermohonanSelesai = $permohonan?->status === 'disetujui' || true;
        $isPengadaanSelesai = $dbItem->status !== 'draft';
        $isPembelianSelesai = $kontrak !== null;
        $isPenerimaanSelesai = $dbItem->Penerimaan !== null || $isSelesai;

        $stepper = [
            [
                'id' => 'permohonan',
                'label' => 'Permohonan',
                'status' => $isPermohonanSelesai ? 'selesai' : 'current',
                'icon' => 'check',
            ],
            [
                'id' => 'pengadaan',
                'label' => 'Pengadaan',
                'status' => $isPengadaanSelesai ? 'selesai' : ($isPermohonanSelesai ? 'current' : 'pending'),
                'icon' => 'file',
            ],
            [
                'id' => 'pembelian',
                'label' => 'Pembelian Barang',
                'status' => $isPembelianSelesai ? 'selesai' : ($isPengadaanSelesai ? 'current' : 'pending'),
                'icon' => 'cart',
            ],
            [
                'id' => 'penerimaan',
                'label' => 'Penerimaan Barang',
                'status' => $isPenerimaanSelesai ? 'selesai' : ($isPembelianSelesai ? 'current' : 'pending'),
                'icon' => 'package',
            ],
            [
                'id' => 'selesai',
                'label' => 'Selesai',
                'status' => $isSelesai ? 'selesai' : ($isPenerimaanSelesai ? 'current' : 'pending'),
                'sublabel' => $isSelesai ? 'Pembayaran Selesai' : 'Menunggu bukti pembayaran',
                'icon' => 'target',
            ],
        ];

        // Timeline Log dari StatusHistory di Database
        $dbHistories = StatusHistory::where(function ($q) use ($dbItem, $permohonan) {
            $q->where('ref_type', 'pengadaan')->where('ref_id', $dbItem->id);
            if ($permohonan) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $permohonan->id));
            }
        })->with('Actor.role')->orderBy('created_at', 'desc')->get();

        $timeline = $dbHistories->map(function (StatusHistory $h): array {
            $actorNama = $h->Actor?->nama ?? 'Sistem';
            $roleNama = $h->Actor?->role?->nama ?? '';

            $statusLamaLabel = ucwords(str_replace('_', ' ', $h->status_lama ?? ''));
            $statusBaruLabel = ucwords(str_replace('_', ' ', $h->status_baru ?? ''));

            $deskripsi = "Status {$h->ref_type} diperbarui dari {$statusLamaLabel} menjadi {$statusBaruLabel} oleh {$actorNama}".($roleNama ? " ({$roleNama})" : '');

            if ($h->status_baru === 'selesai') {
                $deskripsi = "Pencairan dana dan pembayaran telah diselesaikan oleh {$actorNama} (Keuangan)";
            } elseif ($h->status_baru === 'berjalan') {
                $deskripsi = 'Paket pengadaan aktif diproses dan diverifikasi oleh Pejabat Pengadaan & PPK';
            }

            return [
                'waktu' => $h->created_at ? Carbon::parse($h->created_at)->toIso8601String() : null,
                'deskripsi' => $deskripsi,
            ];
        })->values()->all();

        // Data Bukti Bayar jika sudah selesai
        $existingBuktiDocs = [];
        if ($pembayaran) {
            $buktiDocs = $pembayaran->Dokumen()->where('tipe_dokumen', 'bukti_bayar')->orderBy('id', 'asc')->get();
            $defaultTgl = $rencana?->tanggal_jatuh_tempo ? Carbon::parse($rencana->tanggal_jatuh_tempo) : now();

            foreach ($buktiDocs as $bDoc) {
                $docDate = $bDoc->created_at ? Carbon::parse($bDoc->created_at) : $defaultTgl;
                $existingBuktiDocs[] = [
                    'id' => $bDoc->id,
                    'nama' => $bDoc->nama_asli,
                    'ukuran' => $this->formatBytes((int) ($bDoc->ukuran_bytes ?? 0)),
                    'ukuran_bytes' => (int) ($bDoc->ukuran_bytes ?? 0),
                    'url' => "/api/v1/keuangan/pengadaan/{$dbItem->id}/dokumen/{$bDoc->id}",
                    'tanggal_pembayaran' => $docDate->toIso8601String(),
                ];
            }
        }

        return [
            'id' => $dbItem->id,
            'nomor_pengadaan' => $nomorPengadaan,
            'nomor_permohonan' => $nomorPermohonan,
            'judul' => $judulPengadaan,
            'unit_pemohon' => $unitNama,
            'tanggal_pengajuan' => $tglPengajuanIso,
            'tanggal_pengingat' => $tglPengingatIso,
            'status' => $isSelesai ? 'selesai' : 'menunggu_input',
            'status_label' => $isSelesai ? 'Selesai' : 'Menunggu Input',
            'informasi_pengadaan' => [
                'no_pengadaan' => $nomorPengadaan,
                'jenis_pengadaan' => $dbItem->Jenis?->nama ?? '-',
                'nominal_estimasi' => $nominalEstimasi,
                'verifikasi_pp' => $verifikasiPpText,
                'nomor_permohonan' => $nomorPermohonan,
                'metode_pengadaan' => $dbItem->Metode?->nama ?? '-',
                'biaya_riil' => $biayaRiil,
                'persetujuan_ppk' => $persetujuanPpkText,
                'tanggal_pengajuan' => $tglPengajuanIso,
                'level_pengadaan' => $dbItem->Level?->nama ?? '-',
                'nama_vendor' => $vendorNama,
                'status_pengadaan' => $isSelesai ? 'selesai' : 'menunggu_input',
                'status_label' => $isSelesai ? 'Selesai' : 'Menunggu Input',
            ],
            'tracking_proses' => [
                'stepper' => $stepper,
                'timeline' => $timeline,
            ],
            'dokumen_diterima' => $listDokumen,
            'dokumen_kategori' => $dokumenKategori,
            'jenis_mak' => $jenisMakCards,
            'pembayaran' => [
                'status' => $isSelesai ? 'selesai' : 'menunggu_keuangan',
                'status_label' => $isSelesai ? 'Selesai' : 'Menunggu Pembayaran',
                'can_input_pembayaran' => in_array($pembayaran?->status, ['menunggu_keuangan', 'siap_bayar', 'selesai'], true),
                'tanggal_pembayaran' => $rencana?->tanggal_jatuh_tempo
                    ? Carbon::parse($rencana->tanggal_jatuh_tempo)->toIso8601String()
                    : null,
                'dokumen_bukti_bayar' => $existingBuktiDocs,
            ],
        ];
    }

    /**
     * Menyimpan tanggal pembayaran dan bukti pembayaran untuk paket pengadaan.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $buktiBayarFiles
     * @return array<string, mixed>
     */
    public function simpanBuktiPembayaran(
        int|string $pengadaanId,
        array $data,
        array $buktiBayarFiles,
        User $actor
    ): array {
        return DB::transaction(function () use ($pengadaanId, $data, $buktiBayarFiles, $actor) {
            $pengadaan = Pengadaan::with('Kontrak.RencanaPembayaran.Pembayaran')->findOrFail($pengadaanId);
            $existingPembayaran = $pengadaan->Kontrak?->RencanaPembayaran?->first()?->Pembayaran;
            if (! $existingPembayaran || ! in_array($existingPembayaran->status, ['menunggu_keuangan', 'siap_bayar', 'selesai'], true)) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Form pembayaran masih dikunci. Menunggu pihak PPBJ melanjutkan pembayaran ke Keuangan.',
                ]);
            }

            $kontrak = $pengadaan->Kontrak ?? Kontrak::firstOrCreate(
                ['pengadaan_id' => $pengadaan->id],
                [
                    'tipe' => 'SPK',
                    'nomor' => sprintf('PGD-%s-%04d', now()->format('Y'), $pengadaan->id),
                    'tanggal' => now()->toDateString(),
                    'vendor_nama' => '-',
                    'nominal_kontrak' => $pengadaan->nominal ?? 0,
                ]
            );

            $nominalFinal = (int) (
                $kontrak->nominal_kontrak
                ?: ($pengadaan->nominal
                ?: ($pengadaan->Permohonan?->estimasi_anggaran ?? 0))
            );

            if (empty($kontrak->nominal_kontrak)) {
                $kontrak->nominal_kontrak = $nominalFinal;
                $kontrak->save();
            }

            $rencana = $kontrak->RencanaPembayaran()->first() ?? RencanaPembayaran::firstOrCreate(
                ['kontrak_id' => $kontrak->id],
                [
                    'nominal_rencana' => $nominalFinal,
                    'tanggal_jatuh_tempo' => $data['tanggal_pembayaran'] ?? now()->toDateString(),
                    'status' => 'menunggu',
                ]
            );

            if (empty($rencana->nominal_rencana)) {
                $rencana->nominal_rencana = $nominalFinal;
                $rencana->save();
            }

            $pembayaran = $rencana->Pembayaran ?? Pembayaran::firstOrCreate(
                ['rencana_pembayaran_id' => $rencana->id],
                [
                    'nominal' => $nominalFinal,
                    'revisi_ke' => 0,
                    'status' => 'menunggu_keuangan',
                ]
            );

            if (empty($pembayaran->nominal)) {
                $pembayaran->nominal = $nominalFinal;
                $pembayaran->save();
            }

            // Tangani pembaruan jika dalam mode edit
            $isEdit = ! empty($data['is_edit']);
            $existingItems = $data['existing_items'] ?? [];
            if (! is_array($existingItems)) {
                $existingItems = json_decode((string) $existingItems, true) ?: [];
            }

            $keptDocIds = [];
            foreach ($existingItems as $eItem) {
                if (! empty($eItem['id'])) {
                    $docId = (int) $eItem['id'];
                    $doc = Dokumen::where('ref_type', 'pembayaran')
                        ->where('ref_id', $pembayaran->id)
                        ->where('id', $docId)
                        ->first();

                    if ($doc) {
                        $keptDocIds[] = $doc->id;
                        if (! empty($eItem['tanggal_pembayaran'])) {
                            $doc->created_at = Carbon::parse($eItem['tanggal_pembayaran'])
                                ->setTime(now()->hour, now()->minute, now()->second);
                            $doc->save();
                        }
                    }
                }
            }

            if ($isEdit) {
                Dokumen::where('ref_type', 'pembayaran')
                    ->where('ref_id', $pembayaran->id)
                    ->where('tipe_dokumen', 'bukti_bayar')
                    ->whereNotIn('id', $keptDocIds)
                    ->delete();
            }

            // Simpan setiap berkas bukti bayar baru
            $tanggalList = $data['tanggal_pembayaran_list'] ?? [];
            if (! is_array($tanggalList)) {
                $tanggalList = [$tanggalList];
            }

            $uploadedDocs = [];
            foreach ($buktiBayarFiles as $idx => $file) {
                if ($file instanceof UploadedFile) {
                    $itemTanggal = $tanggalList[$idx] ?? ($data['tanggal_pembayaran'] ?? now()->toDateString());
                    $createdAt = Carbon::parse($itemTanggal)->setTime(now()->hour, now()->minute, now()->second);

                    $originalName = $file->getClientOriginalName();
                    $storedPath = $file->store('dokumen/pembayaran', 'local');
                    $storedFileName = basename((string) $storedPath);

                    $dokumen = Dokumen::create([
                        'ref_type' => 'pembayaran',
                        'ref_id' => $pembayaran->id,
                        'tipe_dokumen' => 'bukti_bayar',
                        'versi' => 1,
                        'nama_asli' => $originalName,
                        'nama_hash' => $storedFileName,
                        'mime_type' => $file->getClientMimeType() ?: 'application/pdf',
                        'ukuran_bytes' => $file->getSize() ?: 0,
                        'uploaded_by' => $actor->id,
                        'created_at' => $createdAt,
                    ]);

                    $uploadedDocs[] = [
                        'id' => $dokumen->id,
                        'nama' => $dokumen->nama_asli,
                        'ukuran_bytes' => (int) $dokumen->ukuran_bytes,
                        'tanggal_pembayaran' => Carbon::parse($createdAt)->toIso8601String(),
                    ];
                }
            }

            // Perbarui status menjadi SELESAI
            $pembayaran->status = 'selesai';
            $pembayaran->save();

            $rencana->status = 'selesai';
            if (! empty($data['tanggal_pembayaran'])) {
                $rencana->tanggal_jatuh_tempo = $data['tanggal_pembayaran'];
            }
            $rencana->save();

            $statusLama = $pengadaan->status;
            $pengadaan->status = 'selesai';
            $pengadaan->save();

            // StatusHistory audit trail
            StatusHistory::create([
                'ref_type' => 'pengadaan',
                'ref_id' => $pengadaan->id,
                'status_lama' => $statusLama,
                'status_baru' => 'selesai',
                'actor_id' => $actor->id,
                'created_at' => now(),
            ]);

            // Broadcast Notifikasi ke PPBJ, PPK, Pemohon
            $targetRoles = ['PPBJ', 'PPK', 'Pemohon'];
            $targetUsers = User::whereHas('role', fn ($q) => $q->whereIn('nama', $targetRoles))->get();

            $nomorKontrak = $kontrak->nomor ?: sprintf('PGD-%s-%04d', now()->format('Y'), $pengadaan->id);
            $judul = $pengadaan->Permohonan?->judul ?: 'Pengadaan Barang & Jasa';

            $notificationService = app(NotificationService::class);
            foreach ($targetUsers as $targetUser) {
                $notificationService->send(
                    $targetUser,
                    'Pengadaan dan Pembayaran Selesai',
                    "Pencairan pembayaran untuk paket {$nomorKontrak} ({$judul}) telah selesai diproses oleh Keuangan.",
                    'pengadaan',
                    $pengadaan->id
                );
            }

            return [
                'pengadaan_id' => $pengadaan->id,
                'pengadaan_status' => 'selesai',
                'uploaded_files' => $uploadedDocs,
            ];
        });
    }

    /**
     * Format bytes to readable size string.
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0).' KB';
        }

        return $bytes.' B';
    }
}
