<?php

namespace App\Services;

use App\Models\ApprovalPermohonan;
use App\Models\Dokumen;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\StatusHistory;
use App\Models\User;
use App\Support\RoleStatusMapper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Bidang2Service
{
    /**
     * Mengambil daftar permohonan pengadaan untuk Wakil Direktur II (Bidang 2).
     */
    public function getPengajuanList(?string $status = 'semua', ?string $search = '', int $perPage = 10): LengthAwarePaginator
    {
        $query = Permohonan::with(['Unit', 'Dokumen', 'PermohonanMak.Mak:id,nama,ppk_user_id', 'PermohonanMak.Mak.Ppk:id,nama,email']);

        if (! empty($status) && $status !== 'semua') {
            $statuses = is_array($status) ? $status : explode(',', $status);
            RoleStatusMapper::applyPermohonanFilter($query, 'Bidang 2', $statuses);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->whereLike('nomor_surat', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('judul', "%{$search}%", caseSensitive: false);
            });
        }

        $paginator = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
        $paginator->through(function (Permohonan $item) {
            $mapped = RoleStatusMapper::mapPermohonan('Bidang 2', $item);
            $item->setAttribute('status', $mapped['status']);
            $item->setAttribute('status_label', $mapped['status_label']);

            return $item;
        });

        return $paginator;
    }

    /**
     * Mengambil daftar paket pengadaan untuk Bidang 2 dengan filter dan paginasi.
     *
     * @param  string|array<int, string>|null  $status
     * @param  array<int, string>|null  $statuses
     */
    public function getPengadaanList(?string $search = '', string|array|null $status = 'semua', ?array $statuses = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Pengadaan::with(['Permohonan.unit', 'Jenis', 'Metode', 'Level', 'Kontrak.RencanaPembayaran.Pembayaran', 'Kontrak.RencanaPembayaran.Reminders']);

        if (is_array($statuses) && $statuses !== []) {
            RoleStatusMapper::applyPengadaanFilter($query, 'Bidang 2', $statuses);
        } elseif (is_string($status) && $status !== '' && $status !== 'semua') {
            RoleStatusMapper::applyPengadaanFilter($query, 'Bidang 2', explode(',', $status));
        } elseif (is_array($status) && $status !== []) {
            RoleStatusMapper::applyPengadaanFilter($query, 'Bidang 2', $status);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                if (preg_match('/^PGD-(\d+)$/i', $search, $matches)) {
                    $q->orWhere('id', (int) $matches[1]);
                } elseif (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }

                $q->orWhereHas('Permohonan', function ($pq) use ($search) {
                    $pq->whereLike('nomor_surat', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('judul', "%{$search}%", caseSensitive: false)
                        ->orWhereHas('Unit', function ($uq) use ($search) {
                            $uq->whereLike('nama', "%{$search}%", caseSensitive: false);
                        });
                });
            });
        }

        return $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString();
    }

    /**
     * Mengambil detail lengkap permohonan pengadaan untuk peran Bidang 2,
     * mencakup dokumen surat permohonan, verifikasi MAK, catatan Perencanaan, dan berkas RKAKL aktif.
     *
     * @return array<string, mixed>
     */
    public function getDetailPengajuan(Permohonan $permohonan): array
    {
        $permohonan->loadMissing([
            'Unit',
            'Creator',
            'Dokumen',
            'PermohonanMak.Mak',
            'Approvals.Actor.Role',
            'Approvals.Memo',
        ]);

        // 1. Ambil dokumen surat permohonan aktif versi terbaru
        $dok = $permohonan->Dokumen()
            ->where('tipe_dokumen', 'surat_permohonan')
            ->latest('versi')
            ->first();

        $dokumenData = $dok ? [
            'id' => $dok->id,
            'nama_asli' => $dok->nama_asli,
            'ukuran_bytes' => (int) ($dok->ukuran_bytes ?? 0),
            'mime_type' => $dok->mime_type ?? 'application/pdf',
            'download_url' => "/api/v1/bidang-2/permohonan/{$permohonan->id}/dokumen",
        ] : null;

        // 2. Ambil daftar MAK yang telah diverifikasi Perencanaan
        $makList = $permohonan->PermohonanMak
            ->filter(fn ($pm) => $pm->Mak !== null)
            ->map(fn ($pm) => [
                'id' => $pm->Mak->id,
                'kode' => (string) ($pm->Mak->kode ?? $pm->Mak->nama),
                'nama' => (string) $pm->Mak->nama,
                'ppk_nama' => $pm->Mak->Ppk?->nama,
            ])
            ->values()
            ->all();

        // 3. Ambil catatan masukan dari Tim Perencanaan
        $approvalPerencanaan = $permohonan->Approvals
            ->filter(fn ($a) => in_array(strtoupper((string) $a->tahap), ['PERENCANAAN', 'PERENCANAAN']))
            ->sortByDesc('id')
            ->first();

        $isMakDetermined = ! empty($makList);
        $catatanPerencanaanCreatedAt = $approvalPerencanaan?->created_at
            ? Carbon::parse($approvalPerencanaan->created_at)->toIso8601String()
            : null;
        $catatanPerencanaan = [
            'pemeriksa_nama' => $approvalPerencanaan?->Actor?->nama ?? $approvalPerencanaan?->Actor?->name ?? null,
            'pemeriksa_peran' => $approvalPerencanaan ? 'Tim Perencanaan' : null,
            'tanggal' => $catatanPerencanaanCreatedAt,
            'created_at' => $catatanPerencanaanCreatedAt,
            'catatan' => $approvalPerencanaan?->alasan ?? null,
        ];

        // 4. Ambil dokumen RKAKL aktif versi tertinggi
        $latestRkakl = Dokumen::where('ref_type', 'rkakl')->orderByDesc('versi')->first();
        $rkaklAktif = [
            'versi' => $latestRkakl ? (int) $latestRkakl->versi : 3,
            'nama_asli' => $latestRkakl?->nama_asli ?? 'RKAKL_TA_2026_Satker_Politeknik_v3.pdf',
            'updated_at' => $latestRkakl?->created_at
                ? Carbon::parse($latestRkakl->created_at)->toIso8601String()
                : null,
            'download_url' => '/api/v1/bidang-2/rkakl/dokumen',
        ];

        // 5. Ambil data keputusan Bidang 2 jika sudah diputuskan
        $approvalBidang2 = $permohonan->Approvals
            ->filter(fn ($a) => in_array(strtoupper((string) $a->tahap), ['BIDANG2', 'BIDANG 2']))
            ->sortByDesc('id')
            ->first();

        $keputusanBidang2 = null;
        if ($approvalBidang2) {
            $keputusanBidang2 = [
                'id' => $approvalBidang2->id,
                'keputusan' => $approvalBidang2->keputusan,
                'alasan' => $approvalBidang2->alasan,
                'memo' => $approvalBidang2->Memo ? [
                    'id' => $approvalBidang2->Memo->id,
                    'nama_asli' => $approvalBidang2->Memo->nama_asli,
                    'ukuran_bytes' => (int) $approvalBidang2->Memo->ukuran_bytes,
                    'download_url' => "/api/v1/bidang-2/pengajuan/{$permohonan->id}/memo",
                ] : null,
                'decided_at' => $approvalBidang2->created_at
                    ? Carbon::parse($approvalBidang2->created_at)->toIso8601String()
                    : null,
            ];
        }

        $createdAtIso = $permohonan->created_at
            ? Carbon::parse($permohonan->created_at)->toIso8601String()
            : null;

        $mapped = RoleStatusMapper::mapPermohonan('Bidang 2', $permohonan);

        return [
            'id' => $permohonan->id,
            'nomor_surat' => (string) ($permohonan->nomor_surat ?? '-'),
            'judul' => (string) ($permohonan->judul ?? '-'),
            'ringkasan_tujuan' => (string) ($permohonan->ringkasan_tujuan ?? ''),
            'unit_nama' => (string) ($permohonan->Unit?->nama ?? '-'),
            'estimasi_anggaran' => (int) ($permohonan->estimasi_anggaran ?? 0),
            'revisi_ke' => (int) ($permohonan->revisi_ke ?? 0),
            'status' => (string) ($permohonan->status ?? 'menunggu_persetujuan'),
            'status_display' => $mapped['status'],
            'status_label' => $mapped['status_label'],
            'tanggal_pengajuan' => $createdAtIso,
            'created_at' => $createdAtIso,
            'is_mak_determined' => $isMakDetermined,
            'mak_list' => $makList,
            'dokumen' => $dokumenData,
            'catatan_perencanaan' => $catatanPerencanaan,
            'catatan_penolakan' => $this->resolveCatatanPenolakan($permohonan),
            'rkakl_aktif' => $rkaklAktif,
            'keputusan_bidang2' => $keputusanBidang2,
        ];
    }

    /**
     * @return array{pemeriksa_peran: string, diperiksa_at: string|null, alasan: string|null}|null
     */
    private function resolveCatatanPenolakan(Permohonan $permohonan): ?array
    {
        if ($permohonan->status !== 'ditolak') {
            return null;
        }

        $penolakan = ApprovalPermohonan::with('Actor')
            ->where('permohonan_id', $permohonan->id)
            ->where('keputusan', 'ditolak')
            ->orderByDesc('revisi_ke')
            ->orderByDesc('id')
            ->first();

        if (! $penolakan) {
            return null;
        }

        $peranMap = [
            'PERENCANAAN' => 'Tim Perencanaan',
            'BIDANG2' => 'Wakil Direktur II (Bidang 2)',
            'PPK' => 'Pejabat Pembuat Komitmen (PPK)',
        ];

        return [
            'pemeriksa_peran' => $peranMap[(string) $penolakan->tahap] ?? (string) $penolakan->tahap,
            'diperiksa_at' => $penolakan->created_at
                ? Carbon::parse($penolakan->created_at)->toIso8601String()
                : null,
            'alasan' => $penolakan->alasan,
        ];
    }

    /**
     * Menyetujui permohonan pengadaan dengan mengunggah dokumen memo persetujuan.
     */
    public function setujuPengajuan(User $actor, Permohonan $permohonan, UploadedFile $fileMemo): Permohonan
    {
        $hasMak = $permohonan->PermohonanMak()->exists();
        abort_unless($hasMak, 422, 'Persetujuan permohonan belum dapat diproses karena Jenis MAK belum ditentukan oleh Tim Perencanaan.');
        abort_if($permohonan->status === 'disetujui', 422, 'Permohonan ini sudah disetujui sebelumnya.');

        return DB::transaction(function () use ($actor, $permohonan, $fileMemo) {
            $statusLama = $permohonan->status;

            // 1. Simpan berkas fisik memo ke direktori privat
            $namaAsli = $fileMemo->getClientOriginalName();
            $extension = $fileMemo->getClientOriginalExtension() ?: 'pdf';
            $namaHash = Str::uuid()->toString().'.'.$extension;
            $pathSimpan = 'dokumen/memo';

            Storage::disk('local')->putFileAs($pathSimpan, $fileMemo, $namaHash);

            // 2. Simpan metadata memo ke tabel dokumen
            $memoDokumen = Dokumen::create([
                'ref_type' => 'approval_permohonan',
                'ref_id' => $permohonan->id,
                'tipe_dokumen' => 'memo_persetujuan',
                'versi' => 1,
                'nama_asli' => $namaAsli,
                'nama_hash' => $namaHash,
                'mime_type' => $fileMemo->getClientMimeType() ?: 'application/pdf',
                'ukuran_bytes' => $fileMemo->getSize(),
                'uploaded_by' => $actor->id,
            ]);

            // 3. Catat keputusan persetujuan pada approval_permohonan
            $revisiAktif = (int) ($permohonan->revisi_ke ?? 0);

            ApprovalPermohonan::updateOrCreate(
                [
                    'permohonan_id' => $permohonan->id,
                    'tahap' => 'BIDANG2',
                    'revisi_ke' => $revisiAktif,
                ],
                [
                    'keputusan' => 'disetujui',
                    'alasan' => null,
                    'memo_dokumen_id' => $memoDokumen->id,
                    'actor_id' => $actor->id,
                ]
            );

            // 4. Update status permohonan (Dual Approval: disetujui jika PPK dan Bidang 2 sama-sama menyetujui)
            $ppkSetuju = ApprovalPermohonan::where('permohonan_id', $permohonan->id)
                ->where('tahap', 'PPK')
                ->where('revisi_ke', $revisiAktif)
                ->where('keputusan', 'disetujui')
                ->exists();

            $statusBaru = $ppkSetuju ? 'disetujui' : 'diteruskan';
            $permohonan->update(['status' => $statusBaru]);

            // 5. Catat audit trail status_history
            StatusHistory::create([
                'ref_type' => 'permohonan',
                'ref_id' => $permohonan->id,
                'status_lama' => $statusLama,
                'status_baru' => $statusBaru,
                'actor_id' => $actor->id,
            ]);

            // Jika kedua pihak telah setuju, broadcast notifikasi ke PPBJ
            if ($ppkSetuju) {
                app(NotificationService::class)->sendToRole(
                    roles: 'PPBJ',
                    judul: 'Permohonan Siap Disusun Paket Pengadaan',
                    pesan: "Permohonan '{$permohonan->judul}' ({$permohonan->nomor_surat}) telah disetujui oleh Bidang 2 dan PPK, serta siap disusun paket pengadaannya.",
                    refType: 'permohonan',
                    refId: $permohonan->id,
                );
            }

            return $permohonan;
        });
    }

    /**
     * Menolak permohonan pengadaan dengan menyertakan catatan alasan penolakan.
     */
    public function tolakPengajuan(User $actor, Permohonan $permohonan, string $alasan): Permohonan
    {
        $hasMak = $permohonan->PermohonanMak()->exists();
        abort_unless($hasMak, 422, 'Penolakan permohonan belum dapat diproses karena Jenis MAK belum ditentukan oleh Tim Perencanaan.');
        abort_if($permohonan->status === 'disetujui', 422, 'Permohonan yang telah disetujui tidak dapat ditolak.');

        return DB::transaction(function () use ($actor, $permohonan, $alasan) {
            $statusLama = $permohonan->status;

            // 1. Catat keputusan penolakan pada approval_permohonan
            ApprovalPermohonan::updateOrCreate(
                [
                    'permohonan_id' => $permohonan->id,
                    'tahap' => 'BIDANG2',
                    'revisi_ke' => $permohonan->revisi_ke ?? 0,
                ],
                [
                    'keputusan' => 'ditolak',
                    'alasan' => trim($alasan),
                    'memo_dokumen_id' => null,
                    'actor_id' => $actor->id,
                ]
            );

            // 2. Update status permohonan menjadi 'ditolak' dan naikkan revisi_ke
            $permohonan->update([
                'status' => 'ditolak',
                'revisi_ke' => ($permohonan->revisi_ke ?? 0) + 1,
            ]);

            // 3. Catat audit trail status_history
            StatusHistory::create([
                'ref_type' => 'permohonan',
                'ref_id' => $permohonan->id,
                'status_lama' => $statusLama,
                'status_baru' => 'ditolak',
                'actor_id' => $actor->id,
            ]);

            return $permohonan;
        });
    }

    /**
     * Mengambil file memo persetujuan untuk diunduh atau dipratinjau.
     *
     * @return array{path: string, nama_asli: string}
     */
    public function ambilMemo(Permohonan $permohonan): array
    {
        $approval = ApprovalPermohonan::where('permohonan_id', $permohonan->id)
            ->where('tahap', 'BIDANG2')
            ->where('keputusan', 'disetujui')
            ->with('Memo')
            ->latest('id')
            ->first();

        abort_unless($approval && $approval->Memo, 404, 'Dokumen memo persetujuan tidak ditemukan.');

        $memo = $approval->Memo;
        $path = 'dokumen/memo/'.$memo->nama_hash;

        abort_unless(Storage::disk('local')->exists($path), 404, 'Berkas fisik memo tidak ditemukan di server.');

        return [
            'path' => $path,
            'nama_asli' => $memo->nama_asli,
        ];
    }
}
