<?php

namespace App\Services;

use App\Models\ApprovalPermohonan;
use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\LevelPengadaan;
use App\Models\MetodePengadaan;
use App\Models\Pengadaan;
use App\Models\StatusHistory;
use App\Models\User;
use App\Support\RoleStatusMapper;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PengadaanQueryService
{
    public function __construct(
        protected PengadaanService $pengadaanService,
        protected PembayaranService $pembayaranService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getDetailPengadaanPerencanaan(Pengadaan $pengadaan): array
    {
        $pengadaan->load([
            'Permohonan.Unit',
            'Permohonan.Creator',
            'Permohonan.PermohonanMak.Mak.Ppk',
            'PermohonanMak.Mak.Ppk',
            'Level',
            'Jenis',
            'Metode',
            'Ppk',
            'Approvals.Actor',
            'Dokumen',
        ]);

        $revisiAktif = (int) ($pengadaan->revisi_ke ?? 0);
        $ppkSudahSetuju = $pengadaan->Approvals->contains(function ($approval) use ($revisiAktif) {
            return strtoupper((string) $approval->tahap) === 'PPK'
                && (int) $approval->revisi_ke === $revisiAktif
                && $approval->keputusan === 'disetujui';
        }) || in_array($pengadaan->status, ['disetujui', 'selesai'], true);

        $opsiPermohonanMak = $pengadaan->Permohonan?->PermohonanMak
            ?->filter(fn ($pm) => $pm->Mak !== null)
            ->map(fn ($pm) => [
                'permohonan_mak_id' => (int) $pm->id,
                'mak_id' => (int) $pm->mak_id,
                'kode' => (string) ($pm->Mak->kode ?? $pm->Mak->nama),
                'nama' => (string) $pm->Mak->nama,
                'ppk_user_id' => (int) ($pm->Mak->ppk_user_id ?? 0),
                'ppk_nama' => (string) ($pm->Mak->Ppk?->nama ?? '-'),
            ])
            ->values()
            ->all() ?? [];

        $roleName = request()->user()?->Role?->nama;
        if ($roleName) {
            $mappedPengadaan = RoleStatusMapper::mapPengadaan($roleName, $pengadaan);
            $pengadaan->setAttribute('status_display', $mappedPengadaan['status']);
            $pengadaan->setAttribute('status_label', $mappedPengadaan['status_label']);
        }

        return [
            'pengadaan' => $pengadaan,
            'dokumen_pengadaan' => $pengadaan->Dokumen,
            'bisa_ubah_mak' => ! $ppkSudahSetuju,
            'opsi_permohonan_mak' => $opsiPermohonanMak,
        ];
    }

    public function baseQueryPp(): Builder
    {
        return Pengadaan::query()
            ->whereHas('Level', fn ($q) => $q->where('perlu_review_pp', true))
            ->with([
                'Permohonan.Unit',
                'Permohonan.Creator',
                'PermohonanMak.Mak.Ppk',
                'Level',
                'Jenis',
                'Metode',
                'Ppk',
                'Approvals.Actor',
                'Kontrak.RencanaPembayaran.Reminders',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardPp(): array
    {
        $base = Pengadaan::query()->whereHas('Level', fn ($q) => $q->where('perlu_review_pp', true));
        $total = (clone $base)->count();

        $menungguQuery = clone $base;
        RoleStatusMapper::applyPengadaanFilter($menungguQuery, 'PP', ['membutuhkan_approval']);
        $menunggu = $menungguQuery->count();

        $disetujuiQuery = clone $base;
        RoleStatusMapper::applyPengadaanFilter($disetujuiQuery, 'PP', ['diproses', 'selesai']);
        $disetujui = $disetujuiQuery->count();

        $ditolakQuery = clone $base;
        RoleStatusMapper::applyPengadaanFilter($ditolakQuery, 'PP', ['ditolak']);
        $ditolak = $ditolakQuery->count();

        $currentYear = Carbon::now()->year;
        $chartBulanan = [];
        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        for ($m = 1; $m <= 12; $m++) {
            $approvedMonthQuery = (clone $base)
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $m);
            RoleStatusMapper::applyPengadaanFilter($approvedMonthQuery, 'PP', ['diproses', 'selesai']);
            $approvedCount = $approvedMonthQuery->count();

            $rejectedMonthQuery = (clone $base)
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $m);
            RoleStatusMapper::applyPengadaanFilter($rejectedMonthQuery, 'PP', ['ditolak']);
            $rejectedCount = $rejectedMonthQuery->count();

            $chartBulanan[] = [
                'bulan' => $namaBulan[$m - 1],
                'bulan_angka' => $m,
                'disetujui' => $approvedCount,
                'ditolak' => $rejectedCount,
            ];
        }

        $perluReviewQuery = clone $this->baseQueryPp();
        RoleStatusMapper::applyPengadaanFilter($perluReviewQuery, 'PP', ['membutuhkan_approval']);

        $pengadaanPerluReview = $perluReviewQuery
            ->orderByDesc('created_at')
            ->limit(4)
            ->get()
            ->each(function (Pengadaan $item): void {
                $mapped = RoleStatusMapper::mapPengadaan('PP', $item);
                $item->setAttribute('status', $mapped['status']);
                $item->setAttribute('status_label', $mapped['status_label']);
            });

        return [
            'stats' => [
                'total' => $total,
                'menunggu' => $menunggu,
                'disetujui' => $disetujui,
                'ditolak' => $ditolak,
            ],
            'chart' => [
                'tahun' => $currentYear,
                'data' => $chartBulanan,
                'total_disetujui' => $disetujui,
                'total_ditolak' => $ditolak,
            ],
            'pengadaan_perlu_review' => $pengadaanPerluReview,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePengadaanPp(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->baseQueryPp();
        $this->applyCommonFilters($query, $filters, 'PP', false);

        $paginator = $query
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(function (Pengadaan $item) {
            $this->attachBidang2ReferenceFields($item, 'PP');

            return $item;
        });

        return $paginator;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetailPengadaanLengkap(Pengadaan $pengadaan, ?User $actor = null): array
    {
        $pengadaan->load([
            'Permohonan.Unit',
            'Permohonan.Creator',
            'PermohonanMak.Mak.Ppk',
            'Level',
            'Jenis',
            'Metode',
            'Ppk',
            'Approvals.Actor',
            'Approvals.Bukti',
            'Kontrak.Rencana.Pembayaran',
            'Penerimaan',
        ]);

        if ($actor && $actor->hasRole('PP') && ! $pengadaan->Level?->perlu_review_pp) {
            abort(403, 'Dokumen pengadaan ini tidak berada dalam kewenangan review PP (Rp50.000.000 - Rp200.000.000).');
        }

        if ($actor && $actor->hasRole('PPK')) {
            $makPpkId = $pengadaan->PermohonanMak?->Mak?->ppk_user_id;
            if ($pengadaan->ppk_id !== null || $makPpkId !== null) {
                $cocok = ((int) $pengadaan->ppk_id === (int) $actor->id)
                    || ((int) $makPpkId === (int) $actor->id);
                if (! $cocok) {
                    abort(403, 'Anda tidak memiliki akses pada dokumen pengadaan milik PPK lain.');
                }
            }

            $isReviewRoute = request()->is('*/review*');
            if ($isReviewRoute && $pengadaan->Level?->perlu_review_pp && ! in_array($pengadaan->status, ['diteruskan', 'disetujui', 'selesai'])) {
                abort(403, 'Dokumen pengadaan ini belum diverifikasi oleh Pejabat Pengadaan (PP).');
            }
        }

        $base = $actor?->hasRole('PPK') ? 'ppk' : 'pp';

        $dokumenPermohonan = Dokumen::where('ref_type', 'permohonan')
            ->where('ref_id', $pengadaan->permohonan_id)
            ->get()
            ->map(function (Dokumen $d) use ($pengadaan, $base) {
                $d->download_url = "/api/v1/{$base}/pengajuan/{$pengadaan->id}/dokumen/{$d->id}";

                return $d;
            });

        $dokumenPengadaan = Dokumen::where('ref_type', 'pengadaan')
            ->where('ref_id', $pengadaan->id)
            ->latest('id')
            ->take(1)
            ->get()
            ->map(function (Dokumen $d) use ($pengadaan, $base) {
                $d->download_url = "/api/v1/{$base}/pengajuan/{$pengadaan->id}/dokumen/{$d->id}";

                return $d;
            });

        $memoPermohonan = $this->permohonanMemos($pengadaan, $actor);

        $assignedMak = $pengadaan->PermohonanMak;
        $makList = $assignedMak?->Mak === null
            ? []
            : [[
                'id' => (int) $assignedMak->Mak->id,
                'kode' => (string) ($assignedMak->Mak->kode ?? ''),
                'nama' => (string) ($assignedMak->Mak->nama ?? '-'),
            ]];

        $roleName = $actor?->Role?->nama ?? request()->user()?->Role?->nama;
        if ($roleName) {
            $mappedPengadaan = RoleStatusMapper::mapPengadaan($roleName, $pengadaan);
            $pengadaan->setAttribute('status_display', $mappedPengadaan['status']);
            $pengadaan->setAttribute('status_label', $mappedPengadaan['status_label']);
        }

        return [
            'pengadaan' => $pengadaan,
            'dokumen_permohonan' => $dokumenPermohonan,
            'dokumen_pengadaan' => $dokumenPengadaan,
            'memo_permohonan' => $memoPermohonan,
            'mak_list' => $makList,
            'tracking' => $this->pengadaanService->buildTrackingData($pengadaan),
        ];
    }

    /**
     * @return Collection<int, Dokumen>
     */
    protected function permohonanMemos(Pengadaan $pengadaan, ?User $actor): Collection
    {
        return ApprovalPermohonan::where('permohonan_id', $pengadaan->permohonan_id)
            ->where('keputusan', 'disetujui')
            ->whereNotNull('memo_dokumen_id')
            ->with('Memo')
            ->orderBy('id')
            ->get()
            ->filter(fn (ApprovalPermohonan $approval) => $approval->Memo !== null)
            ->map(function (ApprovalPermohonan $approval) use ($pengadaan, $actor) {
                $memo = $approval->Memo;
                $tahap = strtoupper((string) $approval->tahap);

                $memo->tipe_dokumen = $tahap === 'BIDANG2' ? 'memo_persetujuan_bidang2' : 'memo_persetujuan_ppk';
                $memo->tahap = $tahap;
                $memo->download_url = $actor?->hasRole('PPK')
                    ? "/api/v1/ppk/pengajuan/{$pengadaan->id}/dokumen/{$memo->id}"
                    : "/api/v1/pp/pengajuan/{$pengadaan->id}/dokumen/{$memo->id}";

                return $memo;
            })
            ->values();
    }

    public function baseQueryPpk(User $ppk): Builder
    {
        return Pengadaan::query()
            ->where(function (Builder $q) use ($ppk) {
                $q->where('ppk_id', $ppk->id)
                    ->orWhereHas('PermohonanMak.Mak', fn ($sub) => $sub->where('ppk_user_id', $ppk->id));
            })
            ->with([
                'Permohonan.Unit',
                'Permohonan.Creator',
                'PermohonanMak.Mak.Ppk',
                'Level',
                'Jenis',
                'Metode',
                'Ppk',
                'Approvals.Actor',
                'Kontrak.RencanaPembayaran.Pembayaran',
                'Kontrak.RencanaPembayaran.Reminders',
            ]);
    }

    private function resolveTanggalPengingat(Pengadaan $item): ?string
    {
        $tanggalPengingat = $item->Kontrak?->RencanaPembayaran
            ?->flatMap(fn ($rencana) => $rencana->Reminders)
            ->sortBy('tanggal_reminder')
            ->first()?->tanggal_reminder;

        return $tanggalPengingat ? Carbon::parse($tanggalPengingat)->toIso8601String() : null;
    }

    private function attachBidang2ReferenceFields(Pengadaan $item, string $role, bool $nullZeroNominal = false): void
    {
        $mapped = RoleStatusMapper::mapPengadaan($role, $item);
        $nominal = (int) ($item->Kontrak?->nominal_kontrak ?? 0);

        $item->setAttribute('nomor_pengadaan', sprintf('PGD-%04d', $item->id));
        $item->setAttribute('nomor_permohonan', $item->Permohonan?->nomor_surat ?? '-');
        $item->setAttribute('judul', $item->Permohonan?->judul ?? '-');
        $item->setAttribute('unit_nama', $item->Permohonan?->Unit?->nama ?? '-');
        $item->setAttribute('nominal', $nominal);
        $item->setAttribute('tanggal_pengingat', $this->resolveTanggalPengingat($item));
        $item->setAttribute('status', $mapped['status']);
        $item->setAttribute('status_label', $mapped['status_label']);
    }

    private function pasangNominalKontrak(Pengadaan $pengadaan): Pengadaan
    {
        $pengadaan->nominal = (int) ($pengadaan->Kontrak?->nominal_kontrak ?? 0);

        return $pengadaan;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardPpk(User $ppk): array
    {
        $base = $this->baseQueryPpk($ppk);
        $tahunIni = Carbon::now()->year;
        $bulanIni = Carbon::now()->month;

        $total = (clone $base)->count();

        $menungguQuery = clone $base;
        RoleStatusMapper::applyPengadaanFilter($menungguQuery, 'PPK', ['membutuhkan_approval', 'menunggu_approval_pembayaran']);
        $menunggu = $menungguQuery->count();

        $disetujuiQuery = (clone $base)->whereIn('status', ['disetujui', 'kontrak_terbit', 'barang_diterima', 'selesai']);
        $disetujui = $disetujuiQuery->count();

        $ditolakQuery = clone $base;
        RoleStatusMapper::applyPengadaanFilter($ditolakQuery, 'PPK', ['ditolak']);
        $ditolak = $ditolakQuery->count();

        $tambahanBulanIni = (clone $base)
            ->whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni)
            ->count();

        $disetujuiBulanIni = (clone $base)
            ->whereYear('created_at', $tahunIni)
            ->whereMonth('created_at', $bulanIni)
            ->whereIn('status', ['disetujui', 'kontrak_terbit', 'barang_diterima', 'selesai'])
            ->count();

        $ditolakTahunIni = (clone $base)
            ->whereYear('created_at', $tahunIni)
            ->where('status', 'ditolak')
            ->count();

        $pengajuanQuery = clone $base;
        RoleStatusMapper::applyPengadaanFilter($pengajuanQuery, 'PPK', ['membutuhkan_approval', 'menunggu_approval_pembayaran']);

        $pengajuanTerbaru = $pengajuanQuery
            ->orderByDesc('created_at')
            ->limit(4)
            ->get()
            ->each(function (Pengadaan $item): void {
                $this->pasangNominalKontrak($item);
                $mapped = RoleStatusMapper::mapPengadaan('PPK', $item);
                $item->setAttribute('status', $mapped['status']);
                $item->setAttribute('status_label', $mapped['status_label']);
            });

        $rowsBulan = (clone $base)
            ->whereYear('created_at', $tahunIni)
            ->whereIn('status', ['disetujui', 'selesai', 'ditolak'])
            ->get(['status', 'created_at']);

        $groupedBulan = $rowsBulan->groupBy(fn ($item) => Carbon::parse($item->created_at)->month);
        $statistikBulanan = collect(range(1, 12))->map(function (int $bulan) use ($groupedBulan) {
            $items = $groupedBulan->get($bulan, collect());

            return [
                'bulan' => $bulan,
                'disetujui' => $items->whereIn('status', ['disetujui', 'selesai'])->count(),
                'ditolak' => $items->where('status', 'ditolak')->count(),
            ];
        })->values()->all();

        $tahunAwal = $tahunIni - 4;
        $rowsTahun = (clone $base)
            ->whereBetween('created_at', [
                Carbon::create($tahunAwal, 1, 1)->startOfDay(),
                Carbon::create($tahunIni, 12, 31)->endOfDay(),
            ])
            ->whereIn('status', ['disetujui', 'selesai', 'ditolak'])
            ->get(['status', 'created_at']);

        $groupedTahun = $rowsTahun->groupBy(fn ($item) => Carbon::parse($item->created_at)->year);
        $statistikTahunan = collect(range($tahunAwal, $tahunIni))->map(function (int $thn) use ($groupedTahun) {
            $items = $groupedTahun->get($thn, collect());

            return [
                'tahun' => $thn,
                'disetujui' => $items->whereIn('status', ['disetujui', 'selesai'])->count(),
                'ditolak' => $items->where('status', 'ditolak')->count(),
            ];
        })->values()->all();

        return [
            'stats' => [
                'total' => $total,
                'menunggu' => $menunggu,
                'disetujui' => $disetujui,
                'ditolak' => $ditolak,
                'tambahan_bulan_ini' => $tambahanBulanIni,
                'disetujui_bulan_ini' => $disetujuiBulanIni,
                'ditolak_tahun_ini' => $ditolakTahunIni,
            ],
            'pengajuan_terbaru' => $pengajuanTerbaru,
            'statistik_bulanan' => $statistikBulanan,
            'statistik_tahunan' => $statistikTahunan,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePengadaanPpk(User $ppk, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->baseQueryPpk($ppk);
        $this->applyCommonFilters($query, $filters, 'PPK', true);

        return $query
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (Pengadaan $item) {
                $this->pasangNominalKontrak($item);
                $this->attachBidang2ReferenceFields($item, 'PPK');

                return $item;
            });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginatePengadaanPpbj(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Pengadaan::query()->with([
            'Permohonan.Unit',
            'PermohonanMak.Mak.Ppk',
            'Jenis',
            'Metode',
            'Level',
            'Ppk',
            'Kontrak.RencanaPembayaran.Reminders',
            'Penerimaan',
        ]);

        $this->applyCommonFilters($query, $filters, 'PPBJ', true, true);

        if (! empty($filters['review_pp']) && $filters['review_pp'] !== 'semua') {
            if ($filters['review_pp'] === 'ya' || $filters['review_pp'] === '1') {
                $query->whereHas('Permohonan', fn ($q) => $q->whereBetween('nilai', [50000000, 200000000]));
            } elseif ($filters['review_pp'] === 'tidak' || $filters['review_pp'] === '0') {
                $query->whereHas('Permohonan', fn ($q) => $q->where(fn ($sub) => $sub->where('nilai', '<', 50000000)->orWhere('nilai', '>', 200000000)));
            }
        }

        return $query
            ->orderByDesc(
                StatusHistory::selectRaw('coalesce(max(status_history.created_at), pengadaan.created_at)')
                    ->where('ref_type', 'pengadaan')
                    ->whereColumn('ref_id', 'pengadaan.id')
            )
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (Pengadaan $item): Pengadaan {
                $item->setAttribute('mak_nama', $item->PermohonanMak?->Mak?->nama);
                $this->attachBidang2ReferenceFields($item, 'PPBJ', true);

                return $item;
            });
    }

    public function getDetailPengadaanPpbj(int $pengadaanId): Pengadaan
    {
        $pengadaan = Pengadaan::with([
            'Permohonan.Unit',
            'Permohonan.Creator',
            'Permohonan.PermohonanMak.Mak',
            'PermohonanMak.Mak.Ppk',
            'Jenis',
            'Metode',
            'Level',
            'Ppk',
            'Kontrak.RencanaPembayaran.Reminders',
            'Kontrak.Dokumen',
            'Penerimaan',
            'Approvals.Actor',
            'Dokumen' => fn ($query) => $query->latest('id'),
        ])->findOrFail($pengadaanId);

        $pengadaan->bisa_edit_draft = in_array($pengadaan->status, ['draft', 'ditolak', 'menunggu_review', 'menunggu_persetujuan', 'review_pp', 'review_ppk'], true);
        $pengadaan->bisa_edit_kontrak = $this->pembayaranService->canEditKontrak($pengadaan);
        $mappedPpbj = RoleStatusMapper::mapPengadaan('PPBJ', $pengadaan);
        $pengadaan->setAttribute('status_display', $mappedPpbj['status']);
        $pengadaan->setAttribute('status_label', $mappedPpbj['status_label']);

        $kontrak = $pengadaan->Kontrak;
        $pengadaan->nominal = $kontrak?->nominal_kontrak !== null ? (int) $kontrak->nominal_kontrak : null;

        $pengadaan->Dokumen->each(function (Dokumen $d) use ($pengadaan) {
            $d->download_url = "/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen/{$d->id}";
        });

        if ($kontrak) {
            $rencana = $kontrak->RencanaPembayaran?->first();
            $reminder = $rencana?->Reminders?->first();
            $kontrak->tanggal_jatuh_tempo = $rencana?->tanggal_jatuh_tempo ? Carbon::parse($rencana->tanggal_jatuh_tempo)->toIso8601String() : null;
            $kontrak->tanggal_reminder = $reminder?->tanggal_reminder ? Carbon::parse($reminder->tanggal_reminder)->toIso8601String() : null;

            if ($kontrak->Dokumen) {
                $kontrak->Dokumen->each(function (Dokumen $d) use ($pengadaan) {
                    $d->download_url = "/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen/{$d->id}";
                });
                $kontrak->dokumen = $kontrak->Dokumen->first(
                    fn (Dokumen $d) => in_array($d->tipe_dokumen, ['dokumen_kontrak', 'surat_kontrak', 'kontrak'], true)
                );
                $kontrak->dokumen_items = $kontrak->Dokumen->values();
                $kontrak->unsetRelation('Dokumen');
            }
        }

        $pengadaan->mak = [
            'id' => $pengadaan->PermohonanMak?->Mak?->id,
            'permohonan_mak_id' => $pengadaan->permohonan_mak_id,
            'nama' => $pengadaan->PermohonanMak?->Mak?->nama ?? '-',
            'kode' => $pengadaan->PermohonanMak?->Mak?->kode ?? '-',
            'ppk_nama' => $pengadaan->Ppk?->nama ?? $pengadaan->PermohonanMak?->Mak?->Ppk?->nama ?? '-',
        ];

        $pengadaan->dokumen_list = $pengadaan->Dokumen->take(1)->values();
        if ($pengadaan->Permohonan) {
            $pengadaan->Permohonan->unit_nama = $pengadaan->Permohonan->Unit?->nama ?? '-';
        }

        if ($pengadaan->Approvals) {
            $pengadaan->Approvals->each(function ($app) {
                $app->catatan = $app->alasan;
                $app->actor_nama = $app->Actor?->nama ?? '-';
            });
        }

        $pengadaan->available_mak = $pengadaan->Permohonan?->PermohonanMak
            ?->filter(fn ($pm) => $pm->Mak !== null)
            ->map(fn ($pm) => [
                'id' => (int) $pm->id,
                'mak_id' => (int) $pm->Mak->id,
                'nama' => (string) $pm->Mak->nama,
                'kode' => (string) ($pm->Mak->kode ?? $pm->Mak->nama),
            ])->values()->all() ?? [];

        $pengadaan->reference_data = [
            'jenis' => JenisPengadaan::select(['id', 'nama'])->orderBy('id')->get()->toArray(),
            'metode' => MetodePengadaan::where(function ($q) use ($pengadaan) {
                $q->where('isActive', true)
                    ->when($pengadaan->metode_id, fn ($sub) => $sub->orWhere('id', $pengadaan->metode_id));
            })->select(['id', 'nama'])->orderBy('id')->get()->toArray(),
            'level' => LevelPengadaan::select(['id', 'nama', 'min_nominal', 'max_nominal', 'perlu_review_pp'])->orderBy('min_nominal')->get()->toArray(),
        ];

        $pengadaan->setAttribute('tracking', $this->pengadaanService->buildTrackingData($pengadaan));

        return $pengadaan;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyCommonFilters(
        Builder $query,
        array $filters,
        string $roleName,
        bool $searchKontrak = false,
        bool $searchVendor = false
    ): void {
        $keyword = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));
        if ($keyword !== '') {
            $query->where(function (Builder $sub) use ($keyword, $searchKontrak, $searchVendor) {
                $sub->whereHas('Permohonan', function ($q) use ($keyword) {
                    $q->whereLike('nomor_surat', "%{$keyword}%", caseSensitive: false)
                        ->orWhereLike('judul', "%{$keyword}%", caseSensitive: false);
                });
                if ($searchKontrak) {
                    $sub->orWhereHas('Kontrak', function ($q) use ($keyword, $searchVendor) {
                        $q->whereLike('nomor', "%{$keyword}%", caseSensitive: false);
                        if ($searchVendor) {
                            $q->orWhereLike('vendor_nama', "%{$keyword}%", caseSensitive: false);
                        }
                    });
                }
            });
        }

        if (! empty($filters['statuses']) && is_array($filters['statuses'])) {
            RoleStatusMapper::applyPengadaanFilter($query, $roleName, $filters['statuses']);
        } elseif (! empty($filters['status']) && $filters['status'] !== 'semua') {
            RoleStatusMapper::applyPengadaanFilter($query, $roleName, [(string) $filters['status']]);
        }

        if (! empty($filters['bulan']) && is_numeric($filters['bulan'])) {
            $query->whereMonth('created_at', (int) $filters['bulan']);
        }

        if (! empty($filters['tahun']) && is_numeric($filters['tahun'])) {
            $query->whereYear('created_at', (int) $filters['tahun']);
        }

        if (! empty($filters['unit_id']) && is_numeric($filters['unit_id'])) {
            $unitId = (int) $filters['unit_id'];
            $query->whereHas('Permohonan', fn ($q) => $q->where('unit_id', $unitId));
        }
    }
}
