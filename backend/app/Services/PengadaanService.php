<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\MetodePengadaan;
use App\Models\Pembayaran;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PengadaanService
{
    public function __construct(
        protected NotificationService $notificationService,
        protected DokumenService $dokumenService
    ) {}

    /**
     * Mengambil konteks dan kelayakan pemecahan pengadaan untuk permohonan tertentu.
     *
     * @return array{
     *     bisaDipecah: bool,
     *     sudahDikunci: bool,
     *     sisaAnggaran: float,
     *     totalNominalPaket: float,
     *     availableMak: array<int, array{id: int, permohonan_mak_id: int, nama: string, kode: string, ppk_id: int, ppk_nama: string}>,
     *     referenceData: array{
     *         jenis: array<int, array{id: int, nama: string}>,
     *         metode: array<int, array{id: int, nama: string}>,
     *         level: array<int, array{id: int, nama: string, min_nominal: float, max_nominal: ?float, perlu_review_pp: bool}>
     *     }
     * }
     */
    public function getSplitContext(int $permohonanId): array
    {
        $permohonan = Permohonan::with([
            'PermohonanMak.Mak.Ppk',
            'Pengadaan',
            'Approvals',
        ])->findOrFail($permohonanId);

        $revisiAktif = (int) ($permohonan->revisi_ke ?? 0);

        $approvalPerencanaanSetuju = $permohonan->Approvals->contains(function ($approval) use ($revisiAktif) {
            return in_array(strtoupper((string) $approval->tahap), ['PERENCANAAN'])
                && (int) $approval->revisi_ke === $revisiAktif
                && $approval->keputusan === 'disetujui';
        });

        $approvalBidang2Setuju = $permohonan->Approvals->contains(function ($approval) use ($revisiAktif) {
            return in_array(strtoupper((string) $approval->tahap), ['BIDANG2', 'BIDANG 2'])
                && (int) $approval->revisi_ke === $revisiAktif
                && $approval->keputusan === 'disetujui';
        });

        $approvalPpkSetuju = $permohonan->Approvals->contains(function ($approval) use ($revisiAktif) {
            return in_array(strtoupper((string) $approval->tahap), ['PPK'])
                && (int) $approval->revisi_ke === $revisiAktif
                && $approval->keputusan === 'disetujui';
        });

        // Sesuai BPMN V1.3: Permohonan dapat dipecah jika telah diverifikasi Perencanaan dan disetujui Bidang 2 serta PPK
        $bisaDipecah = $approvalPerencanaanSetuju && $approvalBidang2Setuju && ($approvalPpkSetuju || in_array($permohonan->status, ['disetujui', 'diproses_ppbj'], true));

        // Permohonan langsung dikunci setelah paket pengadaan dibuat karena langsung disubmit ke reviewer
        $sudahDikunci = $permohonan->Pengadaan->isNotEmpty();

        $estimasi = (int) ($permohonan->estimasi_anggaran ?? 0);
        $sisaAnggaran = $estimasi;

        $availableMak = $permohonan->PermohonanMak
            ->filter(fn ($pm) => $pm->Mak !== null)
            ->map(fn ($pm) => [
                'id' => (int) $pm->Mak->id,
                'permohonan_mak_id' => (int) $pm->id,
                'nama' => (string) $pm->Mak->nama,
                'kode' => (string) ($pm->Mak->nama),
                'ppk_id' => (int) ($pm->Mak->Ppk?->id ?? 0),
                'ppk_nama' => (string) ($pm->Mak->Ppk?->nama ?? '-'),
            ])
            ->values()
            ->all();

        $referenceData = [
            'jenis' => JenisPengadaan::select(['id', 'nama'])->orderBy('id')->get()->toArray(),
            'metode' => MetodePengadaan::where('isActive', true)->select(['id', 'nama'])->orderBy('id')->get()->toArray(),
            'level' => LevelPengadaan::select(['id', 'nama', 'min_nominal', 'max_nominal', 'perlu_review_pp'])
                ->orderBy('min_nominal')
                ->get()
                ->map(fn ($lvl) => [
                    'id' => (int) $lvl->id,
                    'nama' => (string) $lvl->nama,
                    'min_nominal' => (int) $lvl->min_nominal,
                    'max_nominal' => $lvl->max_nominal !== null ? (int) $lvl->max_nominal : null,
                    'perlu_review_pp' => (bool) $lvl->perlu_review_pp,
                ])
                ->all(),
        ];

        return [
            'bisa_dipecah' => $bisaDipecah,
            'sudah_dikunci' => $sudahDikunci,
            'sisa_anggaran' => $sisaAnggaran,
            'total_nominal_paket' => 0,
            'available_mak' => $availableMak,
            'reference_data' => $referenceData,
        ];
    }

    /**
     * Menyimpan paket pengadaan draft dalam satu operasi (bulk create).
     *
     * @param  array<int, array{
     *     permohonan_mak_id: int,
     *     jenis_id: int,
     *     metode_id: int,
     *     nominal: float,
     *     level_id?: ?int,
     *     dokumen?: ?UploadedFile
     * }>  $items
     * @return array<int, Pengadaan>
     *
     * @throws ValidationException
     */
    public function simpanDraftPengadaan(int $permohonanId, array $items, User $actor): array
    {
        $context = $this->getSplitContext($permohonanId);

        if (! $context['bisa_dipecah']) {
            throw ValidationException::withMessages([
                'permohonan' => 'Permohonan belum dapat dipecah menjadi pengadaan karena belum disetujui oleh Perencanaan dan Bidang 2.',
            ]);
        }

        if ($context['sudah_dikunci']) {
            throw ValidationException::withMessages([
                'permohonan' => 'Permohonan telah dikunci karena seluruh paket telah disubmit ke reviewer.',
            ]);
        }

        $permohonan = Permohonan::with(['PermohonanMak.Mak.Ppk', 'Pengadaan'])->findOrFail($permohonanId);

        $makMap = $permohonan->PermohonanMak->keyBy('id');

        return DB::transaction(function () use ($permohonan, $items, $actor, $makMap) {
            $createdPengadaan = [];

            foreach ($items as $item) {
                $permohonanMakId = (int) $item['permohonan_mak_id'];
                $pm = $makMap->get($permohonanMakId);

                if (! $pm) {
                    throw ValidationException::withMessages([
                        'permohonan_mak_id' => 'Mata Anggaran Kegiatan tidak valid untuk permohonan ini.',
                    ]);
                }

                $levelId = (int) $item['level_id'];

                $pengadaan = Pengadaan::create([
                    'permohonan_id' => $permohonan->id,
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => (int) $item['jenis_id'],
                    'metode_id' => (int) $item['metode_id'],
                    'level_id' => $levelId,
                    'ppk_id' => $pm->Mak?->ppk_user_id,
                    'revisi_ke' => 0,
                    'status' => 'menunggu_review',
                ]);

                StatusHistory::create([
                    'ref_type' => 'pengadaan',
                    'ref_id' => $pengadaan->id,
                    'status_lama' => null,
                    'status_baru' => 'menunggu_review',
                    'actor_id' => $actor->id,
                    'created_at' => now(),
                ]);

                if (isset($item['dokumen']) && $item['dokumen'] instanceof UploadedFile) {
                    $file = $item['dokumen'];
                    $namaAsli = $file->getClientOriginalName();
                    $mimeType = $file->getMimeType() ?: 'application/octet-stream';
                    $ukuranBytes = $file->getSize();
                    $namaHash = hash('sha256', uniqid('dokumen_', true)).'.'.$file->getClientOriginalExtension();

                    $file->storeAs('dokumen_pengadaan', $namaHash, 'public');

                    Dokumen::create([
                        'ref_type' => 'pengadaan',
                        'ref_id' => $pengadaan->id,
                        'tipe_dokumen' => 'dokumen_pengadaan',
                        'versi' => 1,
                        'nama_asli' => $namaAsli,
                        'nama_hash' => $namaHash,
                        'mime_type' => $mimeType,
                        'ukuran_bytes' => $ukuranBytes,
                        'uploaded_by' => $actor->id,
                    ]);
                }

                $level = LevelPengadaan::find($levelId);
                if ($level?->perlu_review_pp) {
                    $this->notificationService->sendToRole(
                        roles: 'PP',
                        judul: 'Dokumen Pengadaan Baru Perlu Diverifikasi',
                        pesan: "Dokumen pengadaan paket #{$pengadaan->id} ('{$permohonan->judul}') telah diajukan oleh PPBJ dan menunggu verifikasi PP.",
                        refType: 'pengadaan',
                        refId: $pengadaan->id,
                    );
                } elseif ($pengadaan->ppk_id) {
                    $this->notificationService->send(
                        user: (int) $pengadaan->ppk_id,
                        judul: 'Dokumen Pengadaan Baru Perlu Otorisasi',
                        pesan: "Dokumen pengadaan paket #{$pengadaan->id} ('{$permohonan->judul}') telah diajukan oleh PPBJ dan menunggu otorisasi PPK.",
                        refType: 'pengadaan',
                        refId: $pengadaan->id,
                    );
                }

                $createdPengadaan[] = $pengadaan;
            }

            return $createdPengadaan;
        });
    }

    /**
     * Menghapus paket pengadaan yang masih berstatus draft beserta dokumennya.
     *
     * @throws ValidationException
     */
    public function hapusDraftPengadaan(int $pengadaanId, User $actor): void
    {
        $pengadaan = Pengadaan::with('Dokumen')->findOrFail($pengadaanId);

        if (! in_array($pengadaan->status, ['draft', 'menunggu_review'], true)) {
            throw ValidationException::withMessages([
                'pengadaan' => 'Paket pengadaan tidak dapat dihapus karena sudah diproses lanjut.',
            ]);
        }

        DB::transaction(function () use ($pengadaan) {
            foreach ($pengadaan->Dokumen as $dokumen) {
                if ($dokumen->nama_hash) {
                    Storage::disk('public')->delete('dokumen_pengadaan/'.$dokumen->nama_hash);
                }
                $dokumen->delete();
            }

            $pengadaan->delete();
        });
    }

    /**
     * Mengirim seluruh paket pengadaan draft ke reviewer dan mengunci permohonan.
     *
     * @throws ValidationException
     */
    public function submitKeReviewer(int $permohonanId, User $actor): void
    {
        $permohonan = Permohonan::with(['Pengadaan.Dokumen'])->findOrFail($permohonanId);

        if ($permohonan->Pengadaan->isEmpty()) {
            throw ValidationException::withMessages([
                'pengadaan' => 'Minimal harus ada satu paket pengadaan sebelum disubmit ke reviewer.',
            ]);
        }

        $pendingPackages = $permohonan->Pengadaan->filter(fn ($p) => in_array($p->status, ['draft', 'menunggu_review'], true));

        if ($pendingPackages->isEmpty()) {
            throw ValidationException::withMessages([
                'pengadaan' => 'Seluruh paket pengadaan telah diproses oleh reviewer sebelumnya.',
            ]);
        }

        // Validasi setiap paket: harus ada dokumen pengadaan dan field wajib lengkap
        foreach ($pendingPackages as $paket) {
            $hasDokumen = $paket->Dokumen->contains(fn ($d) => $d->tipe_dokumen === 'dokumen_pengadaan');
            if (! $hasDokumen) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Setiap paket pengadaan wajib memiliki berkas dokumen pengadaan sebelum dikirim ke reviewer.',
                ]);
            }

            if (! $paket->permohonan_mak_id || ! $paket->jenis_id || ! $paket->metode_id || ! $paket->level_id) {
                throw ValidationException::withMessages([
                    'paket' => 'Seluruh informasi paket (MAK, Jenis, Metode, dan Level) wajib diisi lengkap.',
                ]);
            }
        }

        DB::transaction(function () use ($pendingPackages, $actor) {
            foreach ($pendingPackages as $paket) {
                $statusLama = $paket->status;
                $paket->status = 'menunggu_review';
                $paket->save();

                StatusHistory::create([
                    'ref_type' => 'pengadaan',
                    'ref_id' => $paket->id,
                    'status_lama' => $statusLama,
                    'status_baru' => 'menunggu_review',
                    'actor_id' => $actor->id,
                    'created_at' => now(),
                ]);
            }
        });
    }

    /**
     * Menentukan ID level pengadaan berdasarkan batas nominal.
     *
     * @param  Collection<int, LevelPengadaan>  $levels
     */
    private function resolveLevelId(float $nominal, Collection $levels): int
    {
        foreach ($levels as $level) {
            $min = (float) $level->min_nominal;
            $max = $level->max_nominal !== null ? (float) $level->max_nominal : null;

            if ($max !== null) {
                if ($nominal >= $min && $nominal <= $max) {
                    return (int) $level->id;
                }
            } else {
                if ($nominal >= $min) {
                    return (int) $level->id;
                }
            }
        }

        return (int) ($levels->first()?->id ?? 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetailPengadaanPerencanaan(Pengadaan $pengadaan): array
    {
        return app(PengadaanQueryService::class)->getDetailPengadaanPerencanaan($pengadaan);
    }

    /**
     * @throws ValidationException
     */
    public function perbaikiJenisMakPengadaan(Pengadaan $pengadaan, User $actor, int $permohonanMakId): Pengadaan
    {
        $pengadaan->loadMissing(['Approvals', 'Permohonan', 'PermohonanMak.Mak.Ppk']);

        $revisiAktif = (int) ($pengadaan->revisi_ke ?? 0);
        $ppkSudahSetuju = $pengadaan->Approvals->contains(function ($approval) use ($revisiAktif) {
            return strtoupper((string) $approval->tahap) === 'PPK'
                && (int) $approval->revisi_ke === $revisiAktif
                && $approval->keputusan === 'disetujui';
        }) || in_array($pengadaan->status, ['disetujui', 'selesai'], true);

        if ($ppkSudahSetuju) {
            throw ValidationException::withMessages([
                'permohonan_mak_id' => ['Jenis MAK tidak dapat diperbaiki karena Dokumen Pengadaan sudah disetujui oleh PPK.'],
            ]);
        }

        $permohonanMakBaru = PermohonanMak::with('Mak.Ppk')
            ->where('id', $permohonanMakId)
            ->where('permohonan_id', $pengadaan->permohonan_id)
            ->first();

        if (! $permohonanMakBaru || ! $permohonanMakBaru->Mak) {
            throw ValidationException::withMessages([
                'permohonan_mak_id' => ['Jenis MAK harus dipilih dari daftar Jenis MAK yang sudah ditetapkan pada permohonan ini.'],
            ]);
        }

        return DB::transaction(function () use ($pengadaan, $actor, $permohonanMakBaru) {
            $ppkLamaId = $pengadaan->ppk_id ? (int) $pengadaan->ppk_id : null;
            $ppkBaruId = $permohonanMakBaru->Mak?->ppk_user_id ? (int) $permohonanMakBaru->Mak->ppk_user_id : null;
            $statusSekarang = (string) ($pengadaan->status ?: 'menunggu_review');

            $pengadaan->update([
                'permohonan_mak_id' => $permohonanMakBaru->id,
                'ppk_id' => $ppkBaruId,
            ]);

            StatusHistory::create([
                'ref_type' => 'pengadaan',
                'ref_id' => $pengadaan->id,
                'status_lama' => $statusSekarang,
                'status_baru' => $statusSekarang,
                'actor_id' => $actor->id,
            ]);

            $judulPermohonan = $pengadaan->Permohonan?->judul ?? "Pengadaan #{$pengadaan->id}";
            $namaMakBaru = $permohonanMakBaru->Mak?->nama ?? '-';

            // Notifikasi ke PPBJ
            $this->notificationService->sendToRole(
                roles: 'PPBJ',
                judul: 'Perubahan Jenis MAK Dokumen Pengadaan',
                pesan: "Perencanaan telah mengubah Jenis MAK pada pengadaan '{$judulPermohonan}' menjadi '{$namaMakBaru}'.",
                refType: 'pengadaan',
                refId: $pengadaan->id,
            );

            // Notifikasi ke PPK lama bila berubah
            if ($ppkLamaId && $ppkLamaId !== $ppkBaruId) {
                $this->notificationService->send(
                    user: $ppkLamaId,
                    judul: 'Pengalihan Penugasan PPK Pengadaan',
                    pesan: "Penugasan PPK untuk pengadaan '{$judulPermohonan}' dialihkan mengikuti perubahan Jenis MAK ke '{$namaMakBaru}'.",
                    refType: 'pengadaan',
                    refId: $pengadaan->id,
                );
            }

            // Notifikasi ke PPK baru
            if ($ppkBaruId) {
                $this->notificationService->send(
                    user: $ppkBaruId,
                    judul: 'Penugasan PPK Baru dari Perubahan Jenis MAK',
                    pesan: "Pengadaan '{$judulPermohonan}' kini terikat pada Jenis MAK '{$namaMakBaru}' di bawah kewenangan Anda.",
                    refType: 'pengadaan',
                    refId: $pengadaan->id,
                );
            }

            return $pengadaan->fresh([
                'Permohonan.Unit',
                'PermohonanMak.Mak.Ppk',
                'Ppk',
                'Jenis',
                'Metode',
                'Level',
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardPp(): array
    {
        return app(PengadaanQueryService::class)->getDashboardPp();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePengadaanPp(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return app(PengadaanQueryService::class)->paginatePengadaanPp($filters, $perPage);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetailPengadaanLengkap(Pengadaan $pengadaan, ?User $actor = null): array
    {
        return app(PengadaanQueryService::class)->getDetailPengadaanLengkap($pengadaan, $actor);
    }

    /**
     * Normalize monetary fields recursively to integer Rupiah values.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeNominalsToInt(array $data): array
    {
        $monetaryKeys = [
            'estimasi_anggaran',
            'nominal',
            'nominal_kontrak',
            'nominal_rencana',
            'min_nominal',
            'max_nominal',
            'total_anggaran',
            'pagu',
            'total_kontrak',
            'total_dibayar',
        ];

        foreach ($data as $key => $value) {
            if ($key === 'isActive') {
                $data['is_active'] = (bool) $value;
                unset($data['isActive']);

                continue;
            }
            if (is_array($value)) {
                $data[$key] = self::normalizeNominalsToInt($value);
            } elseif (in_array($key, $monetaryKeys, true) && $value !== null && is_numeric($value)) {
                $data[$key] = (int) $value;
            }
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardPpk(User $ppk): array
    {
        return app(PengadaanQueryService::class)->getDashboardPpk($ppk);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePengadaanPpk(User $ppk, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return app(PengadaanQueryService::class)->paginatePengadaanPpk($ppk, $filters, $perPage);
    }

    public function getProfilPengguna(User $user): User
    {
        return app(UserService::class)->getProfilPengguna($user);
    }

    /**
     * Format user profile payload with snake_case keys and ISO 8601 timestamps.
     *
     * @return array<string, mixed>
     */
    public function formatProfilUser(User $user): array
    {
        return app(UserService::class)->formatProfilUser($user);
    }

    public function paginatePengadaanPpbj(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return app(PengadaanQueryService::class)->paginatePengadaanPpbj($filters, $perPage);
    }

    public function getDetailPengadaanPpbj(int $pengadaanId): Pengadaan
    {
        return app(PengadaanQueryService::class)->getDetailPengadaanPpbj($pengadaanId);
    }

    public function updateKlasifikasiPengadaan(Pengadaan $pengadaan, array $data, ?UploadedFile $fileDokumen, User $user): Pengadaan
    {
        if (! in_array($pengadaan->status, ['draft', 'ditolak', 'menunggu_review', 'menunggu_persetujuan', 'review_pp', 'review_ppk'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Data pengadaan hanya dapat diperbarui sebelum disetujui oleh PP/PPK atau saat berstatus ditolak.',
            ]);
        }

        return DB::transaction(function () use ($pengadaan, $data, $fileDokumen, $user) {
            $statusSebelumnya = $pengadaan->status;

            $pengadaan->permohonan_mak_id = $data['permohonan_mak_id'];
            $pengadaan->jenis_id = $data['jenis_id'];
            $pengadaan->metode_id = $data['metode_id'];
            $pengadaan->level_id = $data['level_id'];

            if ($statusSebelumnya === 'ditolak') {
                $pengadaan->status = 'menunggu_review';
            }

            $pengadaan->save();

            if ($fileDokumen) {
                $namaHash = $fileDokumen->hashName();
                $path = $fileDokumen->storeAs('dokumen/pengadaan', $namaHash, 'local');

                $versiBaru = ((int) Dokumen::where('ref_type', 'pengadaan')
                    ->where('ref_id', $pengadaan->id)
                    ->where('tipe_dokumen', 'dokumen_pengadaan')
                    ->max('versi')) + 1;

                Dokumen::create([
                    'ref_type' => 'pengadaan',
                    'ref_id' => $pengadaan->id,
                    'tipe_dokumen' => 'dokumen_pengadaan',
                    'versi' => $versiBaru > 0 ? $versiBaru : 1,
                    'nama_asli' => $fileDokumen->getClientOriginalName(),
                    'nama_hash' => $namaHash,
                    'ukuran_bytes' => $fileDokumen->getSize(),
                    'mime_type' => $fileDokumen->getClientMimeType() ?: 'application/pdf',
                    'uploaded_by' => $user->id,
                ]);
            }

            StatusHistory::create([
                'ref_type' => 'pengadaan',
                'ref_id' => $pengadaan->id,
                'status_lama' => $statusSebelumnya,
                'status_baru' => $pengadaan->status,
                'actor_id' => $user->id,
                'created_at' => now(),
            ]);

            if ($statusSebelumnya === 'ditolak') {
                $pengadaan->loadMissing('Level', 'Permohonan');
                if ($pengadaan->Level?->perlu_review_pp) {
                    $this->notificationService->sendToRole(
                        roles: 'PP',
                        judul: 'Dokumen Pengadaan Telah Direvisi',
                        pesan: "Dokumen pengadaan paket #{$pengadaan->id} ('{$pengadaan->Permohonan?->judul}') telah direvisi oleh PPBJ dan dikirim kembali untuk diverifikasi.",
                        refType: 'pengadaan',
                        refId: $pengadaan->id,
                    );
                } elseif ($pengadaan->ppk_id) {
                    $this->notificationService->send(
                        user: (int) $pengadaan->ppk_id,
                        judul: 'Dokumen Pengadaan Telah Direvisi',
                        pesan: "Dokumen pengadaan paket #{$pengadaan->id} ('{$pengadaan->Permohonan?->judul}') telah direvisi oleh PPBJ dan dikirim kembali untuk diotorisasi.",
                        refType: 'pengadaan',
                        refId: $pengadaan->id,
                    );
                }
            }

            return $pengadaan->fresh(['Permohonan', 'PermohonanMak.Mak', 'Jenis', 'Metode', 'Level', 'Ppk']);
        });
    }

    public function simpanAtauPerbaruiKontrak(Pengadaan $pengadaan, array $data, ?UploadedFile $fileDokumen, User $user, array $multiDokumen = []): Kontrak
    {
        return app(PembayaranService::class)->simpanAtauPerbaruiKontrak($pengadaan, $data, $fileDokumen, $user, $multiDokumen);
    }

    /**
     * Membangun data tracking stepper dan timeline terpadu untuk pengadaan (FR-05).
     *
     * @return array{
     *     stepper: array<int, array{key: string, label: string, status: string}>,
     *     timeline: array<int, array{id: int|string, tanggal: string, keterangan: string, actor_nama: string, aktif: bool}>
     * }
     */
    public function buildTrackingData(Pengadaan $pengadaan): array
    {
        $status = $pengadaan->status;
        $isSelesai = in_array($status, ['selesai', 'barang_diterima', 'pembayaran'], true) || $pengadaan->Penerimaan !== null;
        $isKontrak = in_array($status, ['kontrak_terbit', 'siap_spk', 'berjalan', 'barang_diterima', 'pembayaran', 'selesai'], true) || $pengadaan->Kontrak !== null;
        $isReview = in_array($status, ['menunggu_review', 'menunggu_persetujuan', 'diteruskan', 'disetujui'], true);

        // 1. Evaluasi 5 tahapan stepper
        $stepper = [
            [
                'key' => 'permohonan',
                'label' => 'Permohonan',
                'status' => 'selesai',
            ],
            [
                'key' => 'pengadaan',
                'label' => 'Pengadaan',
                'status' => in_array($status, ['draft', 'menunggu_review'], true)
                    ? 'sedang_berlangsung'
                    : 'selesai',
            ],
            [
                'key' => 'pembelian_barang',
                'label' => 'Pembelian Barang',
                'status' => $isKontrak
                    ? ($isSelesai ? 'selesai' : 'sedang_berlangsung')
                    : ($status === 'disetujui' ? 'sedang_berlangsung' : 'belum_dimulai'),
            ],
            [
                'key' => 'penerimaan_barang',
                'label' => 'Penerimaan Barang',
                'status' => $isSelesai
                    ? 'selesai'
                    : ($status === 'barang_diterima' ? 'sedang_berlangsung' : 'belum_dimulai'),
            ],
            [
                'key' => 'selesai',
                'label' => 'Selesai',
                'status' => $status === 'selesai' ? 'selesai' : 'belum_dimulai',
            ],
        ];

        // 2. Ambil riwayat status_history pengadaan & permohonan terkait
        $pengadaanHistories = StatusHistory::where('ref_type', 'pengadaan')
            ->where('ref_id', $pengadaan->id)
            ->with(['Actor.Role'])
            ->orderByDesc('id')
            ->get();

        $permohonanHistories = StatusHistory::where('ref_type', 'permohonan')
            ->where('ref_id', $pengadaan->permohonan_id)
            ->with(['Actor.Role'])
            ->orderByDesc('id')
            ->get();

        $combinedEvents = collect();

        foreach ($pengadaanHistories as $h) {
            $actorRole = $h->Actor?->Role?->nama ?? 'Pengguna';
            $actorNama = $h->Actor?->nama ?? $h->Actor?->name ?? 'Sistem';

            $keterangan = match ($h->status_baru) {
                'berjalan' => 'Pembelian barang sedang berlangsung',
                'kontrak_terbit' => 'Surat kontrak dan SPK diterbitkan oleh PPBJ',
                'disetujui' => 'Pengadaan diteruskan ke PPBJ untuk penerbitan surat kontrak',
                'diteruskan' => "Dokumen pengadaan diverifikasi oleh {$actorRole} ({$actorNama}) dan diteruskan ke PPK",
                'menunggu_review' => 'Paket pengadaan dibuat dan dikirim ke reviewer oleh PPBJ',
                'barang_diterima' => 'Barang diterima dan dokumentasi penerimaan diunggah',
                'pembayaran' => 'Dokumen pembayaran disetujui oleh PPK dan Bidang 2',
                'selesai' => 'Pengadaan selesai dan seluruh dokumen disetujui',
                'ditolak' => 'Dokumen pengadaan ditolak dan dikembalikan ke PPBJ',
                default => 'Status pengadaan diperbarui menjadi '.ucwords(str_replace('_', ' ', (string) $h->status_baru)),
            };

            $combinedEvents->push([
                'id' => 'pgd-'.(int) $h->id,
                'created_at' => $h->created_at,
                'tanggal' => $h->created_at ? Carbon::parse($h->created_at)->toIso8601String() : now()->toIso8601String(),
                'keterangan' => $keterangan,
                'actor_nama' => "{$actorRole} - {$actorNama}",
                'raw_id' => (int) $h->id,
                'is_pengadaan' => true,
            ]);
        }

        foreach ($permohonanHistories as $h) {
            $keterangan = match ($h->status_baru) {
                'disetujui' => 'Permohonan diteruskan ke PPBJ untuk proses pengadaan',
                'diteruskan', 'menunggu_bidang2' => 'Jenis MAK diverifikasi oleh Tim Perencanaan',
                'diajukan' => 'Permohonan diajukan oleh Pemohon',
                'ditolak' => 'Permohonan ditolak oleh Pemeriksa',
                default => 'Permohonan diperbarui menjadi '.ucwords(str_replace('_', ' ', (string) $h->status_baru)),
            };

            $combinedEvents->push([
                'id' => 'prm-'.(int) $h->id,
                'created_at' => $h->created_at,
                'tanggal' => $h->created_at ? Carbon::parse($h->created_at)->toIso8601String() : now()->toIso8601String(),
                'keterangan' => $keterangan,
                'actor_nama' => $h->Actor?->nama ?? 'Sistem',
                'raw_id' => (int) $h->id,
                'is_pengadaan' => false,
            ]);
        }

        // Urutkan dari yang terbaru ke terlama
        $sortedEvents = $combinedEvents->sortByDesc(function ($item) {
            $ts = $item['created_at'] ? Carbon::parse($item['created_at'])->timestamp : 0;

            return $ts * 100000 + ($item['is_pengadaan'] ? 1000 : 0) + $item['raw_id'];
        })->values();

        // Singkirkan duplikat keterangan berurutan jika ada
        $filtered = collect();
        $lastKet = null;
        foreach ($sortedEvents as $ev) {
            if ($ev['keterangan'] !== $lastKet) {
                $filtered->push($ev);
                $lastKet = $ev['keterangan'];
            }
        }

        $timeline = [];
        foreach ($filtered as $idx => $ev) {
            $timeline[] = [
                'id' => $ev['id'],
                'tanggal' => $ev['tanggal'],
                'keterangan' => $ev['keterangan'],
                'actor_nama' => $ev['actor_nama'],
                'aktif' => $idx === 0, // Event paling baru aktif
            ];
        }

        // Jika riwayat status_history kosong, berikan fallback informatif
        if (empty($timeline)) {
            $timeline[] = [
                'id' => 'init',
                'tanggal' => $pengadaan->created_at ? Carbon::parse($pengadaan->created_at)->toIso8601String() : now()->toIso8601String(),
                'keterangan' => 'Paket pengadaan diterbitkan dalam sistem SIPBAJA',
                'actor_nama' => 'PPBJ',
                'aktif' => true,
            ];
        }

        return [
            'stepper' => $stepper,
            'timeline' => $timeline,
        ];
    }

    /**
     * Mengambil konteks pembayaran, BAST & foto perlengkapan, serta status tagihan & legalitas vendor untuk PPBJ (FR-40 - FR-45).
     */
    public function getPembayaranContext(Pengadaan $pengadaan): array
    {
        return app(PembayaranService::class)->getPembayaranContext($pengadaan);
    }

    /**
     * Upload / Re-upload dokumen tagihan pembayaran oleh PPBJ (FR-41, FR-42).
     */
    public function uploadDokumenTagihan(Pengadaan $pengadaan, UploadedFile $file, ?float $nominal, ?string $catatan, User $actor): array
    {
        return app(PembayaranService::class)->uploadDokumenTagihan($pengadaan, $file, $nominal, $catatan, $actor);
    }

    /**
     * Upload / Re-upload dokumen legalitas vendor oleh PPBJ (FR-43, FR-44, FR-45).
     */
    public function uploadLegalitasVendor(Pengadaan $pengadaan, UploadedFile $file, User $actor): array
    {
        return app(PembayaranService::class)->uploadLegalitasVendor($pengadaan, $file, $actor);
    }

    /**
     * Meneruskan pembayaran yang sudah disetujui PPK & Bidang 2 ke Keuangan.
     */
    public function teruskanPembayaranKeKeuangan(Pengadaan $pengadaan, User $actor): array
    {
        return app(PembayaranService::class)->teruskanPembayaranKeKeuangan($pengadaan, $actor);
    }
}
