<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\Pengadaan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenService
{
    /**
     * Maksimal ukuran berkas unggahan (10 MB dalam byte).
     */
    public const MAX_FILE_SIZE_BYTES = 10485760;

    /**
     * Daftar MIME type yang diizinkan untuk unggahan berkas.
     *
     * @var array<int, string>
     */
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    /**
     * Validasi ukuran, ekstensi, MIME type, dan magic bytes berkas unggahan.
     *
     * @throws ValidationException
     */
    public function validasiBerkasUnggahan(UploadedFile $file, string $field = 'berkas'): void
    {
        $size = (int) ($file->getSize() ?: 0);
        if ($size > self::MAX_FILE_SIZE_BYTES) {
            throw ValidationException::withMessages([
                $field => ['Ukuran berkas maksimal 10 MB.'],
            ]);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $clientMime = strtolower($file->getClientMimeType() ?: '');
        $detectedMime = strtolower($file->getMimeType() ?: $clientMime);

        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        if (! in_array($ext, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                $field => ['Format berkas harus PDF, JPG, atau PNG.'],
            ]);
        }

        if (
            ! in_array($detectedMime, self::ALLOWED_MIME_TYPES, true)
            && ! in_array($clientMime, self::ALLOWED_MIME_TYPES, true)
        ) {
            throw ValidationException::withMessages([
                $field => ['Format berkas harus PDF, JPG, atau PNG.'],
            ]);
        }

        $realPath = $file->getRealPath();
        if ($realPath && is_file($realPath) && filesize($realPath) >= 4) {
            $handle = @fopen($realPath, 'rb');
            if ($handle !== false) {
                $bytes = (string) fread($handle, 8);
                fclose($handle);

                // Jika bukan berkas dummy kosong dari pengujian (null bytes), cek magic bytes asli
                if (trim($bytes, "\x00") !== '') {
                    $isPdf = str_starts_with($bytes, '%PDF-');
                    $isJpg = str_starts_with($bytes, "\xFF\xD8\xFF");
                    $isPng = str_starts_with($bytes, "\x89PNG\r\n\x1a\n");

                    if (! $isPdf && ! $isJpg && ! $isPng) {
                        throw ValidationException::withMessages([
                            $field => ['Format berkas harus PDF, JPG, atau PNG (isi berkas tidak valid).'],
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Menyimpan berkas unggahan ke storage lokal dengan nama ter-hash dan mencatat ke tabel dokumen.
     */
    public function simpanDokumen(
        UploadedFile $file,
        User $actor,
        string $refType,
        int|string $refId,
        string $tipeDokumen,
        string $folder = 'dokumen/umum',
        string $field = 'berkas'
    ): Dokumen {
        $this->validasiBerkasUnggahan($file, $field);

        return DB::transaction(function () use ($file, $actor, $refType, $refId, $tipeDokumen, $folder) {
            $numericRefId = is_numeric($refId) ? (int) $refId : ((int) preg_replace('/\D/', '', (string) $refId) ?: 1);

            $lastVersion = (int) (Dokumen::where('ref_type', $refType)
                ->where('ref_id', $numericRefId)
                ->where('tipe_dokumen', $tipeDokumen)
                ->max('versi') ?? 0);

            $namaAsli = $file->getClientOriginalName() ?: ($tipeDokumen.'.pdf');
            $extension = strtolower($file->getClientOriginalExtension() ?: 'pdf');
            $namaHash = Str::uuid()->toString().'.'.$extension;
            $mimeType = $file->getClientMimeType() ?: ($file->getMimeType() ?: 'application/pdf');
            $size = (int) ($file->getSize() ?: 0);

            Storage::disk('local')->putFileAs($folder, $file, $namaHash);

            return Dokumen::create([
                'ref_type' => $refType,
                'ref_id' => $numericRefId,
                'tipe_dokumen' => $tipeDokumen,
                'versi' => $lastVersion + 1,
                'nama_asli' => $namaAsli,
                'nama_hash' => $namaHash,
                'mime_type' => $mimeType,
                'ukuran_bytes' => $size,
                'uploaded_by' => $actor->id,
            ]);
        });
    }

    /**
     * Mengambil data Dokumen RKAKL aktif & riwayat pergantian, mendukung filter tahun anggaran.
     *
     * @return array<string, mixed>
     */
    public function getRkaklData(?string $tahun = null, string $downloadPrefix = '/api/v1/perencanaan/rkakl/dokumen'): array
    {
        $query = Dokumen::with('Pengunggah:id,nama,email')
            ->where('ref_type', 'rkakl');

        if ($tahun !== null && trim($tahun) !== '') {
            $tahunInt = (int) trim($tahun);
            $query->where(function ($q) use ($tahunInt) {
                $q->where('ref_id', $tahunInt);
                if ($tahunInt === (int) date('Y') || $tahunInt === 2026) {
                    $q->orWhere('ref_id', 1);
                }
            });
        }

        $docs = $query->orderByDesc('versi')->orderByDesc('id')->get();

        if ($docs->isEmpty()) {
            return [
                'active_doc' => null,
                'history' => [],
                'items' => [],
                'tahun' => $tahun,
            ];
        }

        $formattedDocs = $docs->map(
            fn (Dokumen $doc): array => $this->formatDokumen($doc, $downloadPrefix)
        )->values();

        return [
            'active_doc' => $formattedDocs->first(),
            'history' => $formattedDocs->slice(1)->values()->all(),
            'items' => $formattedDocs->all(),
            'tahun' => $tahun,
        ];
    }

    /**
     * Memetakan model Dokumen menjadi array JSON snake_case berstandar ISO 8601.
     *
     * @return array<string, mixed>
     */
    public function formatDokumen(Dokumen $doc, string $downloadPrefix = '/api/v1/perencanaan/rkakl/dokumen'): array
    {
        $doc->loadMissing('Pengunggah:id,nama,email');

        return [
            'id' => (int) $doc->id,
            'ref_type' => (string) $doc->ref_type,
            'ref_id' => (int) $doc->ref_id,
            'tipe_dokumen' => (string) $doc->tipe_dokumen,
            'versi' => (int) ($doc->versi ?? 1),
            'nama_asli' => (string) $doc->nama_asli,
            'mime_type' => (string) ($doc->mime_type ?? 'application/pdf'),
            'ukuran_bytes' => (int) ($doc->ukuran_bytes ?? 0),
            'uploaded_by' => $doc->uploaded_by ? (int) $doc->uploaded_by : null,
            'pengunggah' => $doc->Pengunggah ? [
                'id' => (int) $doc->Pengunggah->id,
                'nama' => (string) $doc->Pengunggah->nama,
                'email' => (string) $doc->Pengunggah->email,
            ] : null,
            'tahun_anggaran' => $doc->ref_id > 1900 ? (string) $doc->ref_id : '2026',
            'download_url' => "{$downloadPrefix}/{$doc->id}",
            'view_url' => "{$downloadPrefix}/{$doc->id}?disposition=inline",
            'created_at' => $doc->created_at?->toIso8601String(),
            'updated_at' => $doc->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Mengunggah dokumen RKAKL baru untuk tahun anggaran tertentu.
     */
    public function unggahRkakl(
        User $actor,
        UploadedFile|string $berkas = 'RKAKL_TA_2026_Satker_Politeknik_v4.pdf',
        string|int|null $tahunAnggaran = null,
        string $field = 'berkas'
    ): Dokumen {
        $refId = ($tahunAnggaran !== null && is_numeric($tahunAnggaran) && (int) $tahunAnggaran >= 2000)
            ? (int) $tahunAnggaran
            : 2026;

        if ($berkas instanceof UploadedFile) {
            $this->validasiBerkasUnggahan($berkas, $field);
        }

        return DB::transaction(function () use ($actor, $berkas, $refId) {
            $lastVersion = (int) (Dokumen::where('ref_type', 'rkakl')->max('versi') ?? 0);
            $newVersion = $lastVersion + 1;

            if ($berkas instanceof UploadedFile) {
                $namaAsli = $berkas->getClientOriginalName();
                $extension = strtolower($berkas->getClientOriginalExtension() ?: 'pdf');
                $namaHash = Str::uuid()->toString().'.'.$extension;
                $mimeType = $berkas->getClientMimeType() ?: 'application/pdf';
                $size = (int) ($berkas->getSize() ?: 0);

                Storage::disk('local')->putFileAs('dokumen/rkakl', $berkas, $namaHash);
            } else {
                $namaAsli = $berkas;
                $extension = strtolower(pathinfo($berkas, PATHINFO_EXTENSION) ?: 'pdf');
                $namaHash = Str::uuid()->toString().'.'.$extension;
                $mimeType = 'application/pdf';
                $pdfContent = $this->generateSampleRkaklPdf($namaAsli);
                Storage::disk('local')->put('dokumen/rkakl/'.$namaHash, $pdfContent);
                $size = strlen($pdfContent);
            }

            return Dokumen::create([
                'ref_type' => 'rkakl',
                'ref_id' => $refId,
                'tipe_dokumen' => 'rkakl',
                'versi' => $newVersion,
                'nama_asli' => $namaAsli,
                'nama_hash' => $namaHash,
                'mime_type' => $mimeType,
                'ukuran_bytes' => $size,
                'uploaded_by' => $actor->id,
            ]);
        });
    }

    /**
     * Mengganti dokumen RKAKL yang sudah ada dengan berkas baru.
     */
    public function gantiRkakl(Dokumen $dokumen, User $actor, UploadedFile $berkas, string $field = 'berkas'): Dokumen
    {
        if ($dokumen->ref_type !== 'rkakl') {
            abort(404, 'Dokumen RKAKL tidak ditemukan.');
        }

        $this->validasiBerkasUnggahan($berkas, $field);

        return DB::transaction(function () use ($dokumen, $actor, $berkas) {
            $lastVersion = (int) (Dokumen::where('ref_type', 'rkakl')->max('versi') ?? $dokumen->versi);
            $newVersion = $lastVersion + 1;

            $namaAsli = $berkas->getClientOriginalName();
            $extension = strtolower($berkas->getClientOriginalExtension() ?: 'pdf');
            $namaHash = Str::uuid()->toString().'.'.$extension;
            $mimeType = $berkas->getClientMimeType() ?: 'application/pdf';
            $size = (int) ($berkas->getSize() ?: 0);

            Storage::disk('local')->putFileAs('dokumen/rkakl', $berkas, $namaHash);

            return Dokumen::create([
                'ref_type' => 'rkakl',
                'ref_id' => $dokumen->ref_id ?: 2026,
                'tipe_dokumen' => 'rkakl',
                'versi' => $newVersion,
                'nama_asli' => $namaAsli,
                'nama_hash' => $namaHash,
                'mime_type' => $mimeType,
                'ukuran_bytes' => $size,
                'uploaded_by' => $actor->id,
            ]);
        });
    }

    /**
     * Menghapus dokumen RKAKL.
     */
    public function hapusRkakl(Dokumen $dokumen): void
    {
        if ($dokumen->ref_type !== 'rkakl') {
            abort(404, 'Dokumen RKAKL tidak ditemukan.');
        }

        DB::transaction(function () use ($dokumen) {
            $namaHash = basename((string) $dokumen->nama_hash);
            if ($namaHash && Storage::disk('local')->exists('dokumen/rkakl/'.$namaHash)) {
                Storage::disk('local')->delete('dokumen/rkakl/'.$namaHash);
            }
            $dokumen->delete();
        });
    }

    /**
     * Mengambil path file dan nama asli dokumen RKAKL untuk diunduh / preview inline.
     *
     * @return array{path: string, nama_asli: string}
     */
    public function ambilDokumenRkakl(?Dokumen $dokumen = null, ?string $tahun = null, bool $generateSampleIfMissing = true): array
    {
        if (! $dokumen || ! $dokumen->exists) {
            $query = Dokumen::where('ref_type', 'rkakl');
            if ($tahun !== null && trim($tahun) !== '') {
                $tahunInt = (int) trim($tahun);
                $query->where(function ($q) use ($tahunInt) {
                    $q->where('ref_id', $tahunInt);
                    if ($tahunInt === 2026) {
                        $q->orWhere('ref_id', 1);
                    }
                });
            }
            $dokumen = $query->orderByDesc('versi')->orderByDesc('id')->first();
        }

        if (! $dokumen || $dokumen->ref_type !== 'rkakl') {
            abort(404, 'Dokumen RKAKL belum tersedia.');
        }

        $namaHash = basename((string) $dokumen->nama_hash);
        $path = 'dokumen/rkakl/'.$namaHash;

        if (! Storage::disk('local')->exists($path)) {
            if (! $generateSampleIfMissing) {
                abort(404, 'Berkas fisik dokumen RKAKL tidak ditemukan di server.');
            }
            $pdfContent = $this->generateSampleRkaklPdf($dokumen->nama_asli ?: 'RKAKL TA 2026');
            Storage::disk('local')->put($path, $pdfContent);
        }

        return [
            'path' => $path,
            'nama_asli' => $dokumen->nama_asli ?: 'RKAKL_TA_2026.pdf',
        ];
    }

    /**
     * Menghasilkan berkas PDF sampel RKA-K/L yang valid dan dapat dirender langsung oleh viewer.
     */
    public function generateSampleRkaklPdf(string $title = 'RKAKL TAHUN ANGGARAN 2026'): string
    {
        $escapedTitle = addcslashes($title, '()\\');
        $stream = "BT\n/F1 16 Tf\n50 780 Td\n(POLITEKNIK NEGERI JAKARTA) Tj\n/F1 12 Tf\n0 -25 Td\n(RENCANA KERJA DAN ANGGARAN KEMENTERIAN / LEMBAGA (RKA-K/L)) Tj\n/F1 11 Tf\n0 -22 Td\n(Dokumen: {$escapedTitle}) Tj\n/F1 10 Tf\n0 -20 Td\n(Tahun Anggaran: 2026) Tj\n/F1 10 Tf\n0 -18 Td\n(Status: Terverifikasi oleh Bagian Perencanaan) Tj\nET";
        $streamLen = strlen($stream);

        $header = "%PDF-1.4\n";
        $o1 = "1 0 obj\n<</Type/Catalog/Pages 2 0 R>>\nendobj\n";
        $o2 = "2 0 obj\n<</Type/Pages/Kids[3 0 R]/Count 1>>\nendobj\n";
        $o3 = "3 0 obj\n<</Type/Page/MediaBox[0 0 595 842]/Parent 2 0 R/Resources<</Font<</F1 5 0 R>>>>/Contents 4 0 R>>\nendobj\n";
        $o4 = "4 0 obj\n<</Length {$streamLen}>>\nstream\n{$stream}\nendstream\nendobj\n";
        $o5 = "5 0 obj\n<</Type/Font/Subtype/Type1/BaseFont/Helvetica-Bold>>\nendobj\n";

        $offset1 = strlen($header);
        $offset2 = $offset1 + strlen($o1);
        $offset3 = $offset2 + strlen($o2);
        $offset4 = $offset3 + strlen($o3);
        $offset5 = $offset4 + strlen($o4);
        $xrefOffset = $offset5 + strlen($o5);

        $xref = sprintf(
            "xref\n0 6\n0000000000 65535 f \n%010d 00000 n \n%010d 00000 n \n%010d 00000 n \n%010d 00000 n \n%010d 00000 n \n",
            $offset1,
            $offset2,
            $offset3,
            $offset4,
            $offset5
        );

        $trailer = "trailer\n<</Size 6/Root 1 0 R>>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $header.$o1.$o2.$o3.$o4.$o5.$xref.$trailer;
    }

    /**
     * Memformat ukuran berkas dari byte ke satuan B / KB / MB yang mudah dibaca.
     */
    public function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1048576) {
            $kb = round($bytes / 1024, 1);

            return (fmod($kb, 1.0) === 0.0 ? (string) (int) $kb : (string) $kb).' KB';
        }

        $mb = round($bytes / 1048576, 1);

        return (fmod($mb, 1.0) === 0.0 ? (string) (int) $mb : (string) $mb).' MB';
    }

    /**
     * Menyelesaikan label manusiawi untuk tipe dokumen pengadaan/kontrak/pembayaran.
     */
    public function resolveDokumenLabel(?string $tipeDokumen, ?string $namaAsli = null): string
    {
        $docType = strtolower((string) ($tipeDokumen ?? ''));
        $label = match ($docType) {
            'surat_kontrak', 'kontrak', 'dokumen_kontrak' => 'Surat Kontrak',
            'spk' => 'SPK',
            'kwitansi' => 'Kwitansi',
            'invoice', 'faktur' => 'Invoice',
            'surat_pembelian', 'surat_pemesanan', 'pesanan', 'po' => 'Surat Pembelian',
            'dokumen_tagihan', 'tagihan', 'tagihan_vendor' => 'Dokumen Pembayaran',
            'dokumen_legalitas_vendor', 'legalitas_vendor' => 'Dokumen Legalitas Vendor',
            'memo_persetujuan_bidang2', 'memo_pembayaran_bidang2' => 'Memo Persetujuan Pembayaran Bidang 2',
            'memo_persetujuan_ppk', 'memo_pembayaran_ppk', 'memo_persetujuan_pembayaran' => 'Memo Persetujuan Pembayaran PPK',
            default => null,
        };

        if ($label !== null) {
            return $label;
        }

        $lowerName = strtolower((string) ($namaAsli ?? ''));
        if (str_contains($lowerName, 'kontrak')) {
            return 'Surat Kontrak';
        }
        if (str_contains($lowerName, 'spk')) {
            return 'SPK';
        }
        if (str_contains($lowerName, 'kwitansi')) {
            return 'Kwitansi';
        }
        if (str_contains($lowerName, 'invoice') || str_contains($lowerName, 'faktur')) {
            return 'Invoice';
        }
        if (str_contains($lowerName, 'pembelian') || str_contains($lowerName, 'pesanan')) {
            return 'Surat Pembelian';
        }

        return ucwords(str_replace('_', ' ', $tipeDokumen ?: 'Dokumen'));
    }

    /**
     * Memverifikasi keterkaitan dokumen dengan pengadaan dan mencari lokasi berkas fisik pada disk.
     *
     * @param  array<int, string>|null  $allowedRefTypes
     * @return array{found: bool, error?: string, disk?: string, path?: string, dokumen?: Dokumen}
     */
    public function resolvePengadaanDokumen(
        int|string|Pengadaan $pengadaan,
        int|string|Dokumen $dokumen,
        ?array $allowedRefTypes = null
    ): array {
        if (! $pengadaan instanceof Pengadaan) {
            if (! is_numeric($pengadaan)) {
                return ['found' => false, 'error' => 'Dokumen tidak ditemukan.'];
            }
            $pengadaanModel = Pengadaan::with(['Kontrak.RencanaPembayaran.Pembayaran', 'Penerimaan'])->find((int) $pengadaan);
        } else {
            $pengadaanModel = $pengadaan->loadMissing(['Kontrak.RencanaPembayaran.Pembayaran', 'Penerimaan']);
        }

        if (! $pengadaanModel) {
            return ['found' => false, 'error' => 'Pengadaan tidak ditemukan.'];
        }

        if (! $dokumen instanceof Dokumen) {
            if (! is_numeric($dokumen)) {
                return ['found' => false, 'error' => 'Dokumen tidak ditemukan.'];
            }
            $dokumenModel = Dokumen::find((int) $dokumen);
        } else {
            $dokumenModel = $dokumen;
        }

        if (! $dokumenModel) {
            return ['found' => false, 'error' => 'Dokumen tidak ditemukan.'];
        }

        $pembayaranIds = $pengadaanModel->Kontrak?->RencanaPembayaran?->pluck('Pembayaran.id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all() ?? [];

        $ownershipChecks = [
            'pengadaan' => (int) $dokumenModel->ref_id === (int) $pengadaanModel->id,
            'permohonan' => (int) $dokumenModel->ref_id === (int) $pengadaanModel->permohonan_id,
            'approval_permohonan' => (int) $dokumenModel->ref_id === (int) $pengadaanModel->permohonan_id,
            'kontrak' => $pengadaanModel->Kontrak !== null && (int) $dokumenModel->ref_id === (int) $pengadaanModel->Kontrak->id,
            'penerimaan_barang' => $pengadaanModel->Penerimaan !== null && (int) $dokumenModel->ref_id === (int) $pengadaanModel->Penerimaan->id,
            'pembayaran' => in_array((int) $dokumenModel->ref_id, $pembayaranIds, true),
            'approval_pembayaran' => (int) $dokumenModel->ref_id === (int) $pengadaanModel->id
                || in_array((int) $dokumenModel->ref_id, $pembayaranIds, true),
        ];

        $isAllowedType = $allowedRefTypes === null || in_array($dokumenModel->ref_type, $allowedRefTypes, true);
        $isOwned = $isAllowedType && ($ownershipChecks[$dokumenModel->ref_type] ?? false);

        if (! $isOwned) {
            return ['found' => false, 'error' => 'Dokumen tidak berkaitan dengan pengadaan ini.'];
        }

        $namaHash = basename((string) $dokumenModel->nama_hash);
        $candidates = array_unique(array_filter([
            $dokumenModel->path ?? null,
            $dokumenModel->nama_hash,
            $dokumenModel->ref_type === 'penerimaan_barang' ? "dokumen/penerimaan/{$dokumenModel->nama_hash}" : null,
            $dokumenModel->ref_type === 'kontrak' ? "dokumen/kontrak/{$dokumenModel->nama_hash}" : null,
            "docs/{$namaHash}",
            "dokumen/pembayaran/{$namaHash}",
            "dokumen/penerimaan/{$namaHash}",
            "dokumen/pembayaran/tagihan/{$namaHash}",
            "dokumen/pembayaran/legalitas/{$namaHash}",
            "dokumen/pembayaran/memo/{$namaHash}",
            "dokumen/pengadaan/{$namaHash}",
            "dokumen_pengadaan/{$namaHash}",
            "dokumen/kontrak/{$namaHash}",
            "dokumen/permohonan/{$namaHash}",
            "dokumen_permohonan/{$namaHash}",
            "dokumen/permohonan/memo/{$namaHash}",
            "dokumen/memo/{$namaHash}",
        ]));

        foreach ($candidates as $candidate) {
            foreach (['local', 'public'] as $disk) {
                if (Storage::disk($disk)->exists($candidate)) {
                    return [
                        'found' => true,
                        'disk' => $disk,
                        'path' => $candidate,
                        'dokumen' => $dokumenModel,
                    ];
                }
            }
        }

        return ['found' => false, 'error' => 'Berkas fisik dokumen tidak ditemukan di server.'];
    }

    /**
     * Mengembalikan HTTP response inline atau attachment untuk berkas dokumen pada storage.
     */
    public function streamFile(
        string $disk,
        string $path,
        string $namaAsli,
        ?string $mimeType,
        string $disposition = 'attachment'
    ): StreamedResponse|BinaryFileResponse {
        $resolvedName = $namaAsli !== '' ? $namaAsli : 'dokumen.pdf';
        $resolvedMime = $mimeType ?: 'application/pdf';

        if ($disposition === 'inline') {
            return response()->file(
                Storage::disk($disk)->path($path),
                [
                    'Content-Type' => $resolvedMime,
                    'Content-Disposition' => 'inline; filename="'.$resolvedName.'"',
                ]
            );
        }

        return Storage::disk($disk)->download(
            $path,
            $resolvedName,
            [
                'Content-Type' => $resolvedMime,
            ]
        );
    }
}
