<?php

namespace Tests\Feature;

use App\Models\JenisPengadaan;
use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Pembayaran;
use App\Models\PenerimaanBarang;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\RencanaPembayaran;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Support\RoleStatusMapper;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PermohonanPengadaanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllRoleFilterConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Unit $unit;

    private Mak $mak;

    private JenisPengadaan $jenis;

    private MetodePengadaan $metode;

    private LevelPengadaan $levelPerluPp;

    private LevelPengadaan $levelTanpaPp;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['nama' => 'PPBJ']);
        $this->unit = Unit::firstOrCreate(['nama' => 'Unit Test Filter']);
        $this->actor = User::factory()->create([
            'role_id' => $role->id,
            'unit_id' => $this->unit->id,
        ]);
        $this->mak = Mak::create([
            'nama' => 'MAK Filter Test',
            'kode' => 'MAK-FLT',
            'ppk_user_id' => $this->actor->id,
        ]);
        $this->jenis = JenisPengadaan::firstOrCreate(['nama' => 'Barang']);
        $this->metode = MetodePengadaan::firstOrCreate(['nama' => 'Pengadaan Langsung']);
        $this->levelPerluPp = LevelPengadaan::firstOrCreate(
            ['nama' => '50 - 200 Juta Filter'],
            ['min_nominal' => 50000000, 'max_nominal' => 200000000, 'perlu_review_pp' => true]
        );
        $this->levelTanpaPp = LevelPengadaan::firstOrCreate(
            ['nama' => '> 200 Juta Filter'],
            ['min_nominal' => 200000001, 'max_nominal' => 9999999999, 'perlu_review_pp' => false]
        );
    }

    public function test_all_permohonan_role_filters_match_mapped_statuses(): void
    {
        // 1. Diajukan (belum ada MAK)
        $this->createPermohonan('diajukan', false, false);
        // 2. Menunggu persetujuan tanpa MAK
        $this->createPermohonan('menunggu_persetujuan', false, false);
        // 3. Menunggu persetujuan dengan MAK
        $this->createPermohonan('menunggu_persetujuan', true, false);
        // 4. Ditolak
        $this->createPermohonan('ditolak', true, false);
        // 5. Disetujui belum ada Pengadaan
        $this->createPermohonan('disetujui', true, false);
        // 6. Disetujui sudah ada Pengadaan aktif
        $this->createPermohonan('disetujui', true, true, 'menunggu_review');
        // 7. Selesai
        $this->createPermohonan('selesai', true, true, 'selesai');

        $roleStatuses = [
            'Pemohon' => ['diajukan', 'sedang_dalam_proses', 'ditolak', 'selesai'],
            'Perencanaan' => ['diajukan', 'selesai', 'ditolak'],
            'Bidang 2' => ['menunggu_jenis_mak', 'membutuhkan_approval', 'selesai', 'ditolak'],
            'PPK' => ['menunggu_jenis_mak', 'membutuhkan_approval', 'ditolak', 'selesai'],
            'PPBJ' => ['diajukan', 'selesai'],
        ];

        $allPermohonan = Permohonan::with(['PermohonanMak', 'Pengadaan'])->get();

        foreach ($roleStatuses as $role => $statuses) {
            foreach ($statuses as $filterKey) {
                $query = Permohonan::query()->with(['PermohonanMak', 'Pengadaan']);
                RoleStatusMapper::applyPermohonanFilter($query, $role, [$filterKey]);
                $matchedIds = $query->pluck('id')->all();

                $expectedIds = $allPermohonan
                    ->filter(fn (Permohonan $p) => RoleStatusMapper::mapPermohonan($role, $p)['status'] === $filterKey)
                    ->pluck('id')
                    ->all();

                sort($matchedIds);
                sort($expectedIds);

                $this->assertSame(
                    $expectedIds,
                    $matchedIds,
                    "Mismatch filter permohonan untuk role [{$role}] status [{$filterKey}]."
                );
            }
        }
    }

    public function test_all_pengadaan_role_filters_match_mapped_statuses(): void
    {
        // 1. Menunggu review PP (perlu_review_pp = true)
        $this->createPengadaan('menunggu_review', $this->levelPerluPp);
        // 2. Menunggu review langsung PPK (perlu_review_pp = false)
        $this->createPengadaan('menunggu_review', $this->levelTanpaPp);
        // 3. Diteruskan oleh PP ke PPK
        $this->createPengadaan('diteruskan', $this->levelPerluPp);
        // 4. Disetujui (diproses, belum kontrak)
        $this->createPengadaan('disetujui', $this->levelPerluPp);
        // 5. Ditolak
        $this->createPengadaan('ditolak', $this->levelPerluPp);
        // 6. Proses pengadaan dengan Kontrak tanpa Penerimaan (menunggu_dokumentasi PPBJ & Perlengkapan)
        $this->createPengadaan('proses_pengadaan', $this->levelPerluPp, withKontrak: true);
        // 7. Pembayaran menunggu approval (menunggu_persetujuan)
        $this->createPengadaan('pembayaran', $this->levelPerluPp, withKontrak: true, withPenerimaan: true, pembayaranStatus: 'menunggu_persetujuan');
        // 8. Pembayaran perlu revisi
        $this->createPengadaan('pembayaran', $this->levelPerluPp, withKontrak: true, withPenerimaan: true, pembayaranStatus: 'perlu_revisi');
        // 9. Pembayaran proses keuangan (menunggu_keuangan)
        $this->createPengadaan('pembayaran', $this->levelPerluPp, withKontrak: true, withPenerimaan: true, pembayaranStatus: 'menunggu_keuangan');
        // 10. Selesai
        $this->createPengadaan('selesai', $this->levelPerluPp, withKontrak: true, withPenerimaan: true, pembayaranStatus: 'selesai');

        $roleStatuses = [
            'Bidang 2' => ['diproses', 'menunggu_approval_pembayaran', 'ditolak', 'revisi'],
            'PPK' => ['membutuhkan_approval', 'menunggu_approval_pp', 'diproses', 'menunggu_approval_pembayaran', 'ditolak', 'revisi'],
            'PP' => ['membutuhkan_approval', 'ditolak', 'diproses', 'selesai'],
            'PPBJ' => ['menunggu_pp', 'menunggu_ppk', 'sedang_diproses', 'menunggu_dokumentasi', 'menunggu_approval_pembayaran', 'revisi_pembayaran', 'proses_pembayaran', 'selesai'],
            'Keuangan' => ['menunggu_dokumentasi', 'selesai'],
            'Perlengkapan' => ['menunggu_dokumentasi', 'selesai'],
        ];

        $allPengadaan = Pengadaan::with(['Level', 'Kontrak.RencanaPembayaran.Pembayaran', 'Penerimaan'])->get();

        foreach ($roleStatuses as $role => $statuses) {
            foreach ($statuses as $filterKey) {
                $query = Pengadaan::query()->with(['Level', 'Kontrak.RencanaPembayaran.Pembayaran', 'Penerimaan']);
                RoleStatusMapper::applyPengadaanFilter($query, $role, [$filterKey]);
                $matchedIds = $query->pluck('id')->all();

                $expectedIds = $allPengadaan
                    ->filter(fn (Pengadaan $p) => RoleStatusMapper::mapPengadaan($role, $p)['status'] === $filterKey)
                    ->pluck('id')
                    ->all();

                sort($matchedIds);
                sort($expectedIds);

                $this->assertSame(
                    $expectedIds,
                    $matchedIds,
                    "Mismatch filter pengadaan untuk role [{$role}] status [{$filterKey}]."
                );
            }
        }
    }

    private function createPermohonan(
        string $status,
        bool $withMak,
        bool $withPengadaan,
        string $pengadaanStatus = 'menunggu_review'
    ): Permohonan {
        $permohonan = Permohonan::create([
            'nomor_surat' => 'SRT-'.uniqid(),
            'judul' => 'Permohonan '.$status,
            'ringkasan_tujuan' => 'Tujuan pengadaan filter test',
            'estimasi_anggaran' => 75000000,
            'unit_id' => $this->unit->id,
            'created_by' => $this->actor->id,
            'status' => $status,
        ]);

        $pm = null;
        if ($withMak) {
            $pm = PermohonanMak::create([
                'permohonan_id' => $permohonan->id,
                'mak_id' => $this->mak->id,
                'ditentukan_oleh' => $this->actor->id,
            ]);
        }

        if ($withPengadaan) {
            Pengadaan::create([
                'permohonan_id' => $permohonan->id,
                'permohonan_mak_id' => $pm?->id,
                'level_id' => $this->levelPerluPp->id,
                'jenis_id' => $this->jenis->id,
                'metode_id' => $this->metode->id,
                'ppk_id' => $this->actor->id,
                'nominal' => 75000000,
                'status' => $pengadaanStatus,
            ]);
        }

        return $permohonan;
    }

    private function createPengadaan(
        string $status,
        LevelPengadaan $level,
        bool $withKontrak = false,
        bool $withPenerimaan = false,
        ?string $pembayaranStatus = null
    ): Pengadaan {
        $permohonan = $this->createPermohonan('disetujui', true, false);
        $pm = PermohonanMak::where('permohonan_id', $permohonan->id)->first();

        $pengadaan = Pengadaan::create([
            'permohonan_id' => $permohonan->id,
            'permohonan_mak_id' => $pm?->id,
            'level_id' => $level->id,
            'jenis_id' => $this->jenis->id,
            'metode_id' => $this->metode->id,
            'ppk_id' => $this->actor->id,
            'nominal' => 75000000,
            'status' => $status,
        ]);

        if ($withKontrak) {
            $kontrak = Kontrak::create([
                'pengadaan_id' => $pengadaan->id,
                'tipe' => 'SPK',
                'nomor' => 'KTR-'.uniqid(),
                'tanggal' => now()->toDateString(),
                'vendor_nama' => 'PT Vendor Filter',
                'nominal_kontrak' => 75000000,
            ]);

            if ($pembayaranStatus !== null) {
                $rencana = RencanaPembayaran::create([
                    'kontrak_id' => $kontrak->id,
                    'nominal_rencana' => 75000000,
                    'tanggal_jatuh_tempo' => now()->addDays(14)->toDateString(),
                    'status' => 'belum_lunas',
                ]);

                Pembayaran::create([
                    'rencana_pembayaran_id' => $rencana->id,
                    'nominal' => 75000000,
                    'status' => $pembayaranStatus,
                    'revisi_ke' => 0,
                ]);
            }
        }

        if ($withPenerimaan) {
            PenerimaanBarang::create([
                'pengadaan_id' => $pengadaan->id,
                'tanggal_terima' => now()->toDateString(),
                'diterima_oleh' => $this->actor->id,
            ]);
        }

        return $pengadaan;
    }

    public function test_daftar_pengadaan_semua_role_menyertakan_field_standar_dan_tanggal_pengingat(): void
    {
        $this->seed([
            MasterDataSeeder::class,
            PermohonanPengadaanSeeder::class,
        ]);

        $endpoints = [
            ['email' => 'bidang2@pnj.ac.id', 'url' => '/api/v1/bidang-2/pengadaan'],
            ['email' => 'ppbj@pnj.ac.id', 'url' => '/api/v1/ppbj/pengadaan'],
            ['email' => 'pp@pnj.ac.id', 'url' => '/api/v1/pp/pengajuan'],
            ['email' => 'ppk.blufisik@pnj.ac.id', 'url' => '/api/v1/ppk/pengajuan'],
            ['email' => 'perlengkapan@pnj.ac.id', 'url' => '/api/v1/perlengkapan/pengadaan'],
            ['email' => 'keuangan@pnj.ac.id', 'url' => '/api/v1/keuangan/pengadaan'],
        ];

        foreach ($endpoints as $ep) {
            $user = User::where('email', $ep['email'])->firstOrFail();
            $res = $this->actingAs($user, 'sanctum')->getJson($ep['url'])->assertStatus(200);
            $rows = $res->json('data');
            $this->assertNotEmpty($rows, "Daftar pengadaan kosong untuk {$ep['url']}");

            $first = $rows[0];
            foreach (['nomor_pengadaan', 'nomor_permohonan', 'judul', 'unit_nama', 'status', 'status_label'] as $key) {
                $this->assertArrayHasKey($key, $first, "Field [{$key}] hilang pada {$ep['url']}");
            }
            $this->assertArrayHasKey('tanggal_pengingat', $first, "Field [tanggal_pengingat] hilang pada {$ep['url']}");
        }
    }

    public function test_daftar_permohonan_role_terkait_menyertakan_field_standar_bidang2(): void
    {
        $this->seed([
            MasterDataSeeder::class,
            PermohonanPengadaanSeeder::class,
        ]);

        $endpoints = [
            ['email' => 'bidang2@pnj.ac.id', 'url' => '/api/v1/bidang-2/pengajuan'],
            ['email' => 'perencanaan@pnj.ac.id', 'url' => '/api/v1/perencanaan/pengajuan'],
            ['email' => 'ppk.blufisik@pnj.ac.id', 'url' => '/api/v1/ppk/permohonan'],
            ['email' => 'ppbj@pnj.ac.id', 'url' => '/api/v1/ppbj/permohonan'],
        ];

        foreach ($endpoints as $ep) {
            $user = User::where('email', $ep['email'])->firstOrFail();
            $res = $this->actingAs($user, 'sanctum')->getJson($ep['url'])->assertStatus(200);
            $rows = $res->json('data');
            $this->assertNotEmpty($rows, "Daftar permohonan kosong untuk {$ep['url']}");

            $first = $rows[0];
            foreach (['nomor_surat', 'judul', 'unit_nama', 'estimasi_anggaran', 'status', 'status_label', 'created_at'] as $key) {
                $this->assertArrayHasKey($key, $first, "Field [{$key}] hilang pada {$ep['url']}");
            }
        }
    }
}
