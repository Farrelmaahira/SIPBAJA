<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\PenerimaanBarang;
use App\Models\Pengadaan;
use App\Models\StatusHistory;
use App\Models\User;
use App\Support\RoleStatusMapper;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PerlengkapanService
{
    /**
     * Mengambil data agregasi dan daftar pengadaan masuk untuk Dashboard Perlengkapan.
     *
     * @return array{
     *     summary: array{total_pengadaan_masuk: int},
     *     pengadaan_masuk: array<int, array{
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
        $baseQuery = Pengadaan::with(['Permohonan.Unit', 'Kontrak.RencanaPembayaran.Pembayaran', 'Penerimaan'])
            ->whereDoesntHave('Penerimaan')
            ->whereNotIn('status', ['barang_diterima', 'selesai', 'ditolak', 'batal']);

        $totalCount = (clone $baseQuery)->count();
        $dbItems = (clone $baseQuery)->orderBy('id', 'desc')->limit(10)->get();

        $mappedItems = $dbItems->map(function (Pengadaan $item): array {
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
                'nilai_pengajuan' => $this->resolveNilaiRiil($item),
                'status' => 'menunggu_input',
                'status_label' => 'Menunggu Input',
            ];
        })->values()->all();

        return [
            'summary' => [
                'total_pengadaan_masuk' => $totalCount,
            ],
            'pengadaan_masuk' => $mappedItems,
        ];
    }

    /**
     * Mengambil daftar pengadaan untuk Unit Perlengkapan dengan filter dan pagination.
     *
     * @param  array{search?: string, q?: string, status?: string|array<int, string>, statuses?: array<int, string>, bulan?: int|string|null, tahun?: int|string|null}  $filters
     */
    public function getPengadaanList(array $filters = [], int $page = 1, int $perPage = 10): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        $rawStatuses = $filters['statuses'] ?? $filters['status'] ?? [];
        $statuses = is_array($rawStatuses) ? $rawStatuses : ($rawStatuses !== '' ? explode(',', (string) $rawStatuses) : []);
        $statuses = array_values(array_filter(array_map('trim', $statuses)));

        $query = Pengadaan::with(['Permohonan.Unit', 'Kontrak.RencanaPembayaran.Pembayaran.Dokumen', 'Penerimaan'])
            ->whereNotIn('status', ['ditolak', 'batal']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('Kontrak', fn ($k) => $k->whereLike('nomor', "%{$search}%", caseSensitive: false))
                    ->orWhereHas('Permohonan', fn ($p) => $p->whereLike('judul', "%{$search}%", caseSensitive: false)->orWhereLike('nomor_surat', "%{$search}%", caseSensitive: false))
                    ->orWhereHas('Permohonan.Unit', fn ($u) => $u->whereLike('nama', "%{$search}%", caseSensitive: false));
            });
        }

        if ($statuses !== []) {
            RoleStatusMapper::applyPengadaanFilter($query, 'Perlengkapan', $statuses);
        }

        if (! empty($filters['bulan']) && is_numeric($filters['bulan'])) {
            $query->whereMonth('created_at', (int) $filters['bulan']);
        }

        if (! empty($filters['tahun']) && is_numeric($filters['tahun'])) {
            $query->whereYear('created_at', (int) $filters['tahun']);
        }

        $paginator = $query->orderBy('id', 'desc')->paginate($perPage, ['*'], 'page', $page);

        return $paginator->through(function (Pengadaan $item): array {
            $mapped = RoleStatusMapper::mapPengadaan('Perlengkapan', $item);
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
                'nilai_pengajuan' => $this->resolveNilaiRiil($item),
                'status' => $mapped['status'],
                'status_label' => $mapped['status_label'],
                'has_dokumen_pembayaran' => $this->hasDokumenPembayaran($item),
            ];
        });
    }

    /**
     * Mengambil data detail pengadaan untuk Unit Perlengkapan.
     *
     * @return array<string, mixed>
     */
    public function getPengadaanDetail(int|string $id): array
    {
        $dbItem = Pengadaan::with([
            'Permohonan.Unit',
            'Permohonan.Dokumen',
            'Kontrak',
            'Penerimaan.Penerima',
            'Penerimaan.Dokumen',
            'Dokumen',
        ])->findOrFail($id);

        $isSelesai = $dbItem->Penerimaan !== null || in_array($dbItem->status, ['barang_diterima', 'selesai'], true);
        $nomorKontrak = $dbItem->Kontrak?->nomor ?: sprintf('PGD-%s-%04d', now()->format('Y'), $dbItem->id);
        $nomorPermohonan = $dbItem->Permohonan?->nomor_surat
            ? 'Permohonan '.$dbItem->Permohonan->nomor_surat
            : '-';

        // Dokumen pengadaan dari Kontrak/Pengadaan
        $dokumenKontrak = [];
        $allPengadaanDocs = Dokumen::where(function ($q) use ($dbItem) {
            $q->where('ref_type', 'pengadaan')->where('ref_id', $dbItem->id);
            if ($dbItem->Kontrak) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'kontrak')->where('ref_id', $dbItem->Kontrak->id));
            }
        })->get();

        foreach ($allPengadaanDocs as $doc) {
            $docType = strtolower($doc->tipe_dokumen ?? '');
            $lowerName = strtolower($doc->nama_asli ?? '');

            $label = match ($docType) {
                'surat_kontrak', 'kontrak' => 'Surat Kontrak',
                'spk' => 'SPK',
                'kwitansi' => 'Kwitansi',
                'invoice', 'faktur' => 'Invoice',
                'surat_pembelian', 'pesanan', 'po' => 'Surat Pembelian',
                default => null,
            };

            if (! $label) {
                if (str_contains($lowerName, 'kontrak')) {
                    $label = 'Surat Kontrak';
                } elseif (str_contains($lowerName, 'spk')) {
                    $label = 'SPK';
                } elseif (str_contains($lowerName, 'kwitansi')) {
                    $label = 'Kwitansi';
                } elseif (str_contains($lowerName, 'invoice') || str_contains($lowerName, 'faktur')) {
                    $label = 'Invoice';
                } elseif (str_contains($lowerName, 'pembelian') || str_contains($lowerName, 'pesanan')) {
                    $label = 'Surat Pembelian';
                } else {
                    $label = ucwords(str_replace('_', ' ', $doc->tipe_dokumen ?: 'Dokumen'));
                }
            }

            $dokumenKontrak[] = [
                'id' => $doc->id,
                'nama' => $doc->nama_asli,
                'label' => $label,
                'tipe_dokumen' => $doc->tipe_dokumen,
                'mime_type' => $doc->mime_type,
                'tipe' => strtoupper(pathinfo($doc->nama_asli, PATHINFO_EXTENSION) ?: 'PDF'),
                'ukuran' => $this->formatBytes((int) ($doc->ukuran_bytes ?? 0)),
                'ukuran_bytes' => (int) ($doc->ukuran_bytes ?? 0),
                'url' => "/api/v1/perlengkapan/pengadaan/{$dbItem->id}/dokumen/{$doc->id}",
            ];
        }

        // Data penerimaan dari DB
        $penerimaanData = null;
        if ($dbItem->Penerimaan) {
            $penerimaanDocs = Dokumen::where('ref_type', 'penerimaan_barang')
                ->where('ref_id', $dbItem->Penerimaan->id)
                ->get();

            $dokumenBarang = [];
            $dokumentasiFoto = [];

            foreach ($penerimaanDocs as $pDoc) {
                $docItem = [
                    'id' => $pDoc->id,
                    'nama' => $pDoc->nama_asli,
                    'tipe' => strtoupper(pathinfo($pDoc->nama_asli, PATHINFO_EXTENSION) ?: 'PDF'),
                    'ukuran' => $this->formatBytes((int) ($pDoc->ukuran_bytes ?? 0)),
                    'ukuran_bytes' => (int) ($pDoc->ukuran_bytes ?? 0),
                    'url' => "/api/v1/perlengkapan/pengadaan/{$dbItem->id}/dokumen/{$pDoc->id}",
                ];
                if ($pDoc->tipe_dokumen === 'foto_barang') {
                    $dokumentasiFoto[] = $docItem;
                } else {
                    $dokumenBarang[] = $docItem;
                }
            }

            $penerimaanData = [
                'id' => $dbItem->Penerimaan->id,
                'tanggal_terima' => $dbItem->Penerimaan->tanggal_terima
                    ? Carbon::parse($dbItem->Penerimaan->tanggal_terima)->toIso8601String()
                    : null,
                'diterima_oleh' => $dbItem->Penerimaan->Penerima?->nama ?? 'Unit Perlengkapan',
                'dokumen_barang' => $dokumenBarang,
                'dokumentasi_foto' => $dokumentasiFoto,
            ];
        }

        // Timeline dari StatusHistory di DB
        $dbHistories = StatusHistory::where(function ($q) use ($dbItem) {
            $q->where('ref_type', 'pengadaan')->where('ref_id', $dbItem->id);
            if ($dbItem->Permohonan) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $dbItem->Permohonan->id));
            }
        })->with('Actor.role')->orderBy('created_at', 'desc')->get();

        $timeline = $dbHistories->map(function (StatusHistory $h, int $idx): array {
            $actorNama = $h->Actor?->nama ?? 'Sistem';
            $roleNama = $h->Actor?->role?->nama ?? '';
            $statusLamaLabel = ucwords(str_replace('_', ' ', $h->status_lama ?? ''));
            $statusBaruLabel = ucwords(str_replace('_', ' ', $h->status_baru ?? ''));

            return [
                'tanggal' => $h->created_at ? Carbon::parse($h->created_at)->toIso8601String() : null,
                'keterangan' => "Status {$h->ref_type} diperbarui dari {$statusLamaLabel} menjadi {$statusBaruLabel} oleh {$actorNama}".($roleNama ? " ({$roleNama})" : ''),
                'aktif' => $idx === 0,
            ];
        })->values()->all();

        $nominalFix = $this->resolveNilaiRiil($dbItem);

        return [
            'id' => $dbItem->id,
            'nomor_pengadaan' => $nomorKontrak,
            'nomor_permohonan' => $nomorPermohonan,
            'tanggal_pengajuan' => $dbItem->Permohonan?->created_at?->toIso8601String(),
            'judul' => $dbItem->Permohonan?->judul ?? 'Pengadaan Barang & Jasa',
            'diajukan_oleh' => $dbItem->Permohonan?->Unit?->nama ?? '-',
            'nominal' => $nominalFix,
            'nominal_kontrak' => $nominalFix,
            'status' => $isSelesai ? 'selesai' : 'sedang_diproses',
            'status_label' => $isSelesai ? 'Selesai' : 'Sedang Diproses',
            'vendor' => [
                'nama' => $dbItem->Kontrak?->vendor_nama ?: '-',
                'dokumen' => $dokumenKontrak,
            ],
            'tracking' => [
                'stepper' => [
                    ['key' => 'permohonan', 'label' => 'Permohonan', 'status' => 'selesai'],
                    ['key' => 'pengadaan', 'label' => 'Pengadaan', 'status' => 'selesai'],
                    ['key' => 'pembelian_barang', 'label' => 'Pembelian Barang', 'status' => $dbItem->Kontrak ? 'selesai' : 'sedang_diproses'],
                    ['key' => 'penerimaan_barang', 'label' => 'Penerimaan Barang', 'status' => $isSelesai ? 'selesai' : 'sedang_diproses'],
                    ['key' => 'selesai', 'label' => 'Selesai', 'status' => $isSelesai ? 'selesai' : 'belum_dimulai'],
                ],
                'timeline' => $timeline,
            ],
            'penerimaan' => $penerimaanData,
            'has_dokumen_pembayaran' => $this->hasDokumenPembayaran($dbItem),
        ];
    }

    /**
     * Menyimpan data penerimaan barang, unggahan dokumen BAST/pendukung, dan foto dokumentasi.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $dokumenBarangFiles
     * @param  array<int, UploadedFile>  $dokumentasiFotoFiles
     * @return array<string, mixed>
     */
    public function simpanPenerimaanBarang(
        int|string $pengadaanId,
        array $data,
        array $dokumenBarangFiles,
        array $dokumentasiFotoFiles,
        User $actor
    ): array {
        return DB::transaction(function () use ($pengadaanId, $data, $dokumenBarangFiles, $dokumentasiFotoFiles, $actor) {
            $pengadaan = Pengadaan::findOrFail($pengadaanId);

            if ($this->hasDokumenPembayaran($pengadaan)) {
                throw ValidationException::withMessages([
                    'penerimaan' => 'Dokumen BAST dan dokumentasi barang tidak dapat diunggah atau diubah karena pengadaan sudah memiliki dokumen pembayaran.',
                ]);
            }

            $tanggalTerima = $data['tanggal_terima'] ?? now()->toDateString();

            $penerimaan = PenerimaanBarang::updateOrCreate(
                ['pengadaan_id' => $pengadaan->id],
                [
                    'tanggal_terima' => $tanggalTerima,
                    'diterima_oleh' => $actor->id,
                ]
            );
            $penerimaanId = $penerimaan->id;

            // Hapus dokumen barang lama yang sengaja dihapus pengguna
            $hasRetainedDoc = isset($data['retained_dokumen_ids']);
            $clearDokumenBarang = ! empty($data['clear_dokumen_barang']);
            if ($hasRetainedDoc || $clearDokumenBarang) {
                $rawRetained = $data['retained_dokumen_ids'] ?? [];
                $retainedDocIds = array_values(array_filter(array_map('intval', is_array($rawRetained) ? $rawRetained : [])));

                $deletedDocs = Dokumen::where('ref_type', 'penerimaan_barang')
                    ->where('ref_id', $penerimaanId)
                    ->where('tipe_dokumen', '!=', 'foto_barang')
                    ->when(! empty($retainedDocIds), fn ($q) => $q->whereNotIn('id', $retainedDocIds))
                    ->get();

                foreach ($deletedDocs as $d) {
                    if ($d->nama_hash) {
                        Storage::disk('local')->delete('dokumen/penerimaan/'.$d->nama_hash);
                    }
                    $d->delete();
                }
            }

            // Hapus foto dokumentasi lama yang sengaja dihapus pengguna
            $hasRetainedFoto = isset($data['retained_foto_ids']);
            $clearDokumentasiFoto = ! empty($data['clear_dokumentasi_foto']);
            if ($hasRetainedFoto || $clearDokumentasiFoto) {
                $rawRetainedFoto = $data['retained_foto_ids'] ?? [];
                $retainedFotoIds = array_values(array_filter(array_map('intval', is_array($rawRetainedFoto) ? $rawRetainedFoto : [])));

                $deletedFotos = Dokumen::where('ref_type', 'penerimaan_barang')
                    ->where('ref_id', $penerimaanId)
                    ->where('tipe_dokumen', 'foto_barang')
                    ->when(! empty($retainedFotoIds), fn ($q) => $q->whereNotIn('id', $retainedFotoIds))
                    ->get();

                foreach ($deletedFotos as $f) {
                    if ($f->nama_hash) {
                        Storage::disk('local')->delete('dokumen/penerimaan/'.$f->nama_hash);
                    }
                    $f->delete();
                }
            }

            $folderDokumen = 'dokumen/penerimaan';
            $savedDokumenBarang = [];
            foreach ($dokumenBarangFiles as $file) {
                if ($file instanceof UploadedFile) {
                    $namaAsli = $file->getClientOriginalName();
                    $namaHash = Str::uuid()->toString().'.'.($file->getClientOriginalExtension() ?: 'pdf');
                    Storage::disk('local')->putFileAs($folderDokumen, $file, $namaHash);

                    $dok = Dokumen::create([
                        'ref_type' => 'penerimaan_barang',
                        'ref_id' => $penerimaanId,
                        'tipe_dokumen' => 'berita_acara',
                        'versi' => 1,
                        'nama_asli' => $namaAsli,
                        'nama_hash' => $namaHash,
                        'mime_type' => $file->getClientMimeType() ?: 'application/pdf',
                        'ukuran_bytes' => $file->getSize() ?: 0,
                        'uploaded_by' => $actor->id,
                    ]);

                    $savedDokumenBarang[] = [
                        'id' => $dok->id,
                        'nama' => $dok->nama_asli,
                        'tipe' => strtoupper($file->getClientOriginalExtension() ?: 'PDF'),
                        'ukuran' => $this->formatBytes((int) $dok->ukuran_bytes),
                        'ukuran_bytes' => (int) $dok->ukuran_bytes,
                        'url' => "/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/dokumen/{$dok->id}",
                    ];
                }
            }

            $savedDokumentasiFoto = [];
            foreach ($dokumentasiFotoFiles as $file) {
                if ($file instanceof UploadedFile) {
                    $namaAsli = $file->getClientOriginalName();
                    $namaHash = Str::uuid()->toString().'.'.($file->getClientOriginalExtension() ?: 'jpg');
                    Storage::disk('local')->putFileAs($folderDokumen, $file, $namaHash);

                    $dok = Dokumen::create([
                        'ref_type' => 'penerimaan_barang',
                        'ref_id' => $penerimaanId,
                        'tipe_dokumen' => 'foto_barang',
                        'versi' => 1,
                        'nama_asli' => $namaAsli,
                        'nama_hash' => $namaHash,
                        'mime_type' => $file->getClientMimeType() ?: 'image/jpeg',
                        'ukuran_bytes' => $file->getSize() ?: 0,
                        'uploaded_by' => $actor->id,
                    ]);

                    $savedDokumentasiFoto[] = [
                        'id' => $dok->id,
                        'nama' => $dok->nama_asli,
                        'tipe' => strtoupper($file->getClientOriginalExtension() ?: 'JPG'),
                        'ukuran' => $this->formatBytes((int) $dok->ukuran_bytes),
                        'ukuran_bytes' => (int) $dok->ukuran_bytes,
                        'url' => "/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/dokumen/{$dok->id}",
                    ];
                }
            }

            $statusLama = $pengadaan->status;
            $pengadaan->update(['status' => 'barang_diterima']);

            StatusHistory::create([
                'ref_type' => 'pengadaan',
                'ref_id' => $pengadaan->id,
                'status_lama' => $statusLama,
                'status_baru' => 'barang_diterima',
                'actor_id' => $actor->id,
                'created_at' => now(),
            ]);

            $creatorId = $pengadaan->Permohonan?->created_by;
            $targetUsers = User::where(function ($q) use ($creatorId): void {
                $q->whereHas('Role', fn ($r) => $r->whereIn('nama', ['PPBJ', 'PPK']))
                    ->when($creatorId, fn ($sub) => $sub->orWhere('id', $creatorId));
            })
                ->get()
                ->unique('id');
            $judul = $pengadaan->Permohonan?->judul ?: 'Pengadaan Barang & Jasa';
            $nomorPengadaan = sprintf('PGD-%04d', $pengadaan->id);
            $notificationService = app(NotificationService::class);

            foreach ($targetUsers as $targetUser) {
                $notificationService->send(
                    $targetUser,
                    'Penerimaan Barang Dicatat',
                    "Dokumentasi penerimaan barang untuk paket {$nomorPengadaan} ({$judul}) telah dicatat oleh Perlengkapan.",
                    'pengadaan',
                    $pengadaan->id
                );
            }

            return [
                'penerimaan_id' => $penerimaanId,
                'dokumen_barang' => $savedDokumenBarang,
                'dokumentasi_foto' => $savedDokumentasiFoto,
            ];
        });
    }

    /**
     * Format ukuran byte ke string human-readable.
     */
    private function hasDokumenPembayaran(Pengadaan $pengadaan): bool
    {
        if (in_array($pengadaan->status, ['pembayaran', 'selesai'], true)) {
            return true;
        }

        $pengadaan->loadMissing('Kontrak.RencanaPembayaran.Pembayaran.Dokumen');
        $pembayaran = $pengadaan->Kontrak?->RencanaPembayaran?->first()?->Pembayaran;

        if (! $pembayaran) {
            return false;
        }

        return $pembayaran->Dokumen
            ->whereIn('tipe_dokumen', ['dokumen_tagihan', 'bukti_bayar', 'pembayaran', 'tagihan'])
            ->isNotEmpty();
    }

    private function resolveNilaiRiil(Pengadaan $item): int
    {
        $pembayaranNominal = $item->Kontrak?->RencanaPembayaran?->first()?->Pembayaran?->nominal;

        return (int) ($item->Kontrak?->nominal_kontrak ?: ($pembayaranNominal ?: 0));
    }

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
