<?php

namespace Tests\Feature;

use App\Models\ApprovalPembayaran;
use App\Models\ApprovalPengadaan;
use App\Models\ApprovalPermohonan;
use App\Models\Dokumen;
use App\Models\Kontrak;
use App\Models\Notification;
use App\Models\Pembayaran;
use App\Models\PenerimaanBarang;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\RencanaPembayaran;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PermohonanPengadaanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederLifecycleInvariantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([
            MasterDataSeeder::class,
            PermohonanPengadaanSeeder::class,
        ]);
    }

    public function test_semua_skenario_memiliki_rantai_history_dan_timestamp_valid(): void
    {
        $now = Carbon::now()->addMinute();
        $permohonans = Permohonan::all();
        $this->assertCount(count(PermohonanPengadaanSeeder::scenarios()), $permohonans);

        foreach ($permohonans as $permohonan) {
            $histories = StatusHistory::where('ref_type', 'permohonan')
                ->where('ref_id', $permohonan->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $this->assertNotEmpty($histories, "Permohonan {$permohonan->nomor_surat} tidak punya StatusHistory.");
            $this->assertNull($histories->first()->status_lama);
            $this->assertSame($permohonan->status, $histories->last()->status_baru);

            $prevTime = null;
            foreach ($histories as $idx => $h) {
                if ($idx > 0) {
                    $this->assertSame($histories[$idx - 1]->status_baru, $h->status_lama, "Rantai permohonan {$permohonan->nomor_surat} putus.");
                    $this->assertTrue($h->created_at->greaterThanOrEqualTo($prevTime));
                }
                $this->assertTrue($h->created_at->lessThanOrEqualTo($now));
                $prevTime = $h->created_at;
            }
        }

        $pengadaans = Pengadaan::all();
        $this->assertNotEmpty($pengadaans);

        foreach ($pengadaans as $pengadaan) {
            $histories = StatusHistory::where('ref_type', 'pengadaan')
                ->where('ref_id', $pengadaan->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $this->assertNotEmpty($histories, "Pengadaan #{$pengadaan->id} tidak punya StatusHistory.");
            $this->assertNull($histories->first()->status_lama);
            $this->assertSame($pengadaan->status, $histories->last()->status_baru);

            $prevTime = null;
            foreach ($histories as $idx => $h) {
                if ($idx > 0) {
                    $this->assertSame($histories[$idx - 1]->status_baru, $h->status_lama, "Rantai pengadaan #{$pengadaan->id} putus.");
                    $this->assertTrue($h->created_at->greaterThanOrEqualTo($prevTime));
                }
                $this->assertTrue($h->created_at->lessThanOrEqualTo($now));
                $prevTime = $h->created_at;
            }
        }
    }

    public function test_semua_dokumen_memiliki_file_fisik_dan_approval_memiliki_memo(): void
    {
        $now = Carbon::now()->addMinute();
        $dokumens = Dokumen::all();
        $this->assertNotEmpty($dokumens);

        foreach ($dokumens as $dok) {
            $this->assertTrue(
                Storage::disk('local')->exists($dok->nama_hash),
                "File dokumen {$dok->nama_hash} tidak ditemukan di disk local."
            );
            $this->assertGreaterThan(0, Storage::disk('local')->size($dok->nama_hash));
            $this->assertTrue($dok->created_at->lessThanOrEqualTo($now));
        }

        $appPermohonans = ApprovalPermohonan::whereIn('tahap', ['PPK', 'BIDANG2'])
            ->where('keputusan', 'disetujui')
            ->get();
        foreach ($appPermohonans as $app) {
            $this->assertNotNull($app->memo_dokumen_id);
            $this->assertDatabaseHas('dokumen', ['id' => $app->memo_dokumen_id]);
        }

        $appPembayarans = ApprovalPembayaran::where('keputusan', 'disetujui')->get();
        foreach ($appPembayarans as $app) {
            $this->assertNotNull($app->memo_dokumen_id);
            $this->assertDatabaseHas('dokumen', ['id' => $app->memo_dokumen_id]);
        }
    }

    public function test_pengadaan_selesai_memiliki_seluruh_entitas_turunan_dan_bukti_bayar(): void
    {
        $selesaiList = Pengadaan::where('status', 'selesai')->get();
        $this->assertGreaterThanOrEqual(2, $selesaiList->count());

        foreach ($selesaiList as $pengadaan) {
            $kontrak = Kontrak::where('pengadaan_id', $pengadaan->id)->first();
            $this->assertNotNull($kontrak);

            $penerimaan = PenerimaanBarang::where('pengadaan_id', $pengadaan->id)->first();
            $this->assertNotNull($penerimaan);

            $rencana = RencanaPembayaran::where('kontrak_id', $kontrak->id)->first();
            $this->assertNotNull($rencana);
            $this->assertSame('selesai', $rencana->status);

            $pembayaran = Pembayaran::where('rencana_pembayaran_id', $rencana->id)->first();
            $this->assertNotNull($pembayaran);
            $this->assertSame('selesai', $pembayaran->status);

            $this->assertTrue(
                ApprovalPembayaran::where('pembayaran_id', $pembayaran->id)
                    ->where('tahap', 'PPK')
                    ->where('keputusan', 'disetujui')
                    ->exists()
            );
            $this->assertTrue(
                ApprovalPembayaran::where('pembayaran_id', $pembayaran->id)
                    ->where('tahap', 'BIDANG2')
                    ->where('keputusan', 'disetujui')
                    ->exists()
            );

            $buktiCount = Dokumen::where('ref_type', 'pembayaran')
                ->where('ref_id', $pembayaran->id)
                ->where('tipe_dokumen', 'bukti_bayar')
                ->count();
            $this->assertGreaterThanOrEqual(1, $buktiCount);
        }
    }

    public function test_seeder_bersifat_idempoten_saat_dijalankan_dua_kali(): void
    {
        $countsBefore = [
            'permohonan' => Permohonan::count(),
            'pengadaan' => Pengadaan::count(),
            'status_history' => StatusHistory::count(),
            'dokumen' => Dokumen::count(),
            'approval_permohonan' => ApprovalPermohonan::count(),
            'approval_pengadaan' => ApprovalPengadaan::count(),
            'approval_pembayaran' => ApprovalPembayaran::count(),
            'kontrak' => Kontrak::count(),
            'rencana_pembayaran' => RencanaPembayaran::count(),
            'pembayaran' => Pembayaran::count(),
            'penerimaan_barang' => PenerimaanBarang::count(),
            'notifications' => Notification::count(),
        ];

        $this->seed(PermohonanPengadaanSeeder::class);

        $countsAfter = [
            'permohonan' => Permohonan::count(),
            'pengadaan' => Pengadaan::count(),
            'status_history' => StatusHistory::count(),
            'dokumen' => Dokumen::count(),
            'approval_permohonan' => ApprovalPermohonan::count(),
            'approval_pengadaan' => ApprovalPengadaan::count(),
            'approval_pembayaran' => ApprovalPembayaran::count(),
            'kontrak' => Kontrak::count(),
            'rencana_pembayaran' => RencanaPembayaran::count(),
            'pembayaran' => Pembayaran::count(),
            'penerimaan_barang' => PenerimaanBarang::count(),
            'notifications' => Notification::count(),
        ];

        $this->assertSame($countsBefore, $countsAfter);
    }

    public function test_smoke_api_s13_dan_s14_tracking_konteks_pembayaran_dan_detail_keuangan(): void
    {
        $ppbj = User::where('email', 'ppbj@pnj.ac.id')->firstOrFail();
        $keuangan = User::where('email', 'keuangan@pnj.ac.id')->firstOrFail();

        $s13 = Permohonan::where('nomor_surat', 'PRM-PPBJ-005')->firstOrFail()->Pengadaan()->firstOrFail();
        $s14 = Permohonan::where('nomor_surat', 'PRM-PPBJ-004')->firstOrFail()->Pengadaan()->firstOrFail();

        // Detail PPBJ + tracking S13 & S14
        foreach ([$s13, $s14] as $pengadaan) {
            $detailRes = $this->actingAs($ppbj, 'sanctum')
                ->getJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}");
            $detailRes->assertStatus(200);

            $timeline = $detailRes->json('data.tracking.timeline');
            $this->assertIsArray($timeline);
            $this->assertGreaterThan(5, count($timeline));
            $this->assertNotSame('init', $timeline[0]['id'] ?? null);

            $ctxRes = $this->actingAs($ppbj, 'sanctum')
                ->getJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}/pembayaran-context");
            $ctxRes->assertStatus(200);
        }

        // Detail Keuangan S14 menampilkan 3 bukti bayar
        $keuRes = $this->actingAs($keuangan, 'sanctum')
            ->getJson("/api/v1/keuangan/pengadaan/{$s14->id}");
        $keuRes->assertStatus(200);

        $buktiItems = $keuRes->json('data.pembayaran.dokumen_bukti_bayar') ?? [];
        $this->assertCount(3, $buktiItems);
    }
}
