<?php

namespace Tests\Feature;

use App\Models\ApprovalPembayaran;
use App\Models\ApprovalPengadaan;
use App\Models\ApprovalPermohonan;
use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\Kontrak;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Notification;
use App\Models\Pembayaran;
use App\Models\PenerimaanBarang;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\RencanaPembayaran;
use App\Models\StatusHistory;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PermohonanPengadaanSeeder;
use Database\Seeders\Support\LifecycleSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LifecycleOracleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function pdf(string $name = 'dokumen.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    private function png(string $name = 'foto.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 100, 100);
    }

    /**
     * Menormalisasi jejak satu permohonan (dan seluruh pengadaan turunannya) menjadi tuple tanpa ID/timestamp/nama file.
     *
     * @return array<string, mixed>
     */
    private function recordTrace(Permohonan $permohonan): array
    {
        $permohonan->refresh();
        $pengadaans = Pengadaan::where('permohonan_id', $permohonan->id)->orderBy('id')->get();
        $pengadaanIds = $pengadaans->pluck('id')->all();

        $kontrakIds = Kontrak::whereIn('pengadaan_id', $pengadaanIds)->pluck('id')->all();
        $rencanaIds = RencanaPembayaran::whereIn('kontrak_id', $kontrakIds)->pluck('id')->all();
        $pembayaranIds = Pembayaran::whereIn('rencana_pembayaran_id', $rencanaIds)->pluck('id')->all();
        $penerimaanIds = PenerimaanBarang::whereIn('pengadaan_id', $pengadaanIds)->pluck('id')->all();
        $approvalPermohonanIds = ApprovalPermohonan::where('permohonan_id', $permohonan->id)->pluck('id')->all();
        $approvalPengadaanIds = ApprovalPengadaan::whereIn('pengadaan_id', $pengadaanIds)->pluck('id')->all();
        $approvalPembayaranIds = ApprovalPembayaran::whereIn('pembayaran_id', $pembayaranIds)->pluck('id')->all();

        $histories = StatusHistory::with('Actor.Role')
            ->where(function ($q) use ($permohonan, $pengadaanIds): void {
                $q->where(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $permohonan->id));
                if ($pengadaanIds !== []) {
                    $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pengadaan')->whereIn('ref_id', $pengadaanIds));
                }
            })
            ->orderByRaw("CASE WHEN ref_type = 'permohonan' THEN 0 ELSE 1 END")
            ->orderBy('ref_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (StatusHistory $h): array => [
                $h->ref_type,
                $h->status_lama,
                $h->status_baru,
                $h->Actor?->Role?->nama,
            ])
            ->values()
            ->all();

        $dokumens = Dokumen::where(function ($q) use (
            $permohonan,
            $pengadaanIds,
            $kontrakIds,
            $pembayaranIds,
            $penerimaanIds,
            $approvalPengadaanIds

        ): void {
            $q->where(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $permohonan->id));
            if ($pengadaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pengadaan')->whereIn('ref_id', $pengadaanIds));
            }
            if ($kontrakIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'kontrak')->whereIn('ref_id', $kontrakIds));
            }
            if ($pembayaranIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pembayaran')->whereIn('ref_id', $pembayaranIds));
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_pembayaran')->whereIn('ref_id', $pembayaranIds));
            }
            if ($penerimaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'penerimaan_barang')->whereIn('ref_id', $penerimaanIds));
            }
            $q->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_permohonan')->where('ref_id', $permohonan->id));
            if ($approvalPengadaanIds !== []) {
                $q->orWhere(fn ($sub) => $sub->where('ref_type', 'approval_pengadaan')->whereIn('ref_id', $approvalPengadaanIds));
            }
        })
            ->orderByRaw("CASE WHEN ref_type = 'permohonan' THEN 0 ELSE 1 END")
            ->orderBy('ref_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Dokumen $d): array => [
                $d->ref_type,
                $d->tipe_dokumen,
                (int) $d->versi,
            ])
            ->values()
            ->all();

        $approvals = collect()
            ->merge(ApprovalPermohonan::where('permohonan_id', $permohonan->id)->orderBy('id')->get()->map(fn ($a) => ['approval_permohonan', $a->tahap, $a->keputusan, (int) $a->revisi_ke]))
            ->merge(ApprovalPengadaan::whereIn('pengadaan_id', $pengadaanIds)->orderBy('id')->get()->map(fn ($a) => ['approval_pengadaan', $a->tahap, $a->keputusan, (int) $a->revisi_ke]))
            ->merge(ApprovalPembayaran::whereIn('pembayaran_id', $pembayaranIds)->orderBy('id')->get()->map(fn ($a) => ['approval_pembayaran', $a->tahap, $a->keputusan, (int) $a->revisi_ke]))
            ->values()
            ->all();

        $notifications = Notification::with('Penerima.Role')
            ->where(function ($q) use ($permohonan, $pengadaanIds, $pembayaranIds): void {
                $q->where(fn ($sub) => $sub->where('ref_type', 'permohonan')->where('ref_id', $permohonan->id));
                if ($pengadaanIds !== []) {
                    $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pengadaan')->whereIn('ref_id', $pengadaanIds));
                }
                if ($pembayaranIds !== []) {
                    $q->orWhere(fn ($sub) => $sub->where('ref_type', 'pembayaran')->whereIn('ref_id', $pembayaranIds));
                }
            })
            ->orderByRaw("CASE WHEN ref_type = 'permohonan' THEN 0 ELSE 1 END")
            ->orderBy('ref_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Notification $n): array => [
                $n->judul,
                $n->Penerima?->Role?->nama,
            ])
            ->values()
            ->all();

        return [
            'permohonan_status' => $permohonan->status,
            'pengadaan_statuses' => $pengadaans->pluck('status')->all(),
            'pembayaran_statuses' => Pembayaran::whereIn('id', $pembayaranIds)->orderBy('id')->pluck('status')->all(),
            'rencana_statuses' => RencanaPembayaran::whereIn('id', $rencanaIds)->orderBy('id')->pluck('status')->all(),
            'histories' => $histories,
            'dokumens' => $dokumens,
            'approvals' => $approvals,
            'notifications' => $notifications,
        ];
    }

    public function test_happy_path_trace(): void
    {
        Storage::fake('local');
        Mail::fake();

        $pemohon = $this->user('jurusan@pnj.ac.id');
        $perencanaan = $this->user('perencanaan@pnj.ac.id');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $bidang2 = $this->user('bidang2@pnj.ac.id');
        $ppbj = $this->user('ppbj@pnj.ac.id');
        $pp = $this->user('pp@pnj.ac.id');
        $perlengkapan = $this->user('perlengkapan@pnj.ac.id');
        $keuangan = $this->user('keuangan@pnj.ac.id');

        $mak = Mak::where('kode', '532111')->firstOrFail();
        $jenis = JenisPengadaan::where('nama', 'Barang')->firstOrFail();
        $metode = MetodePengadaan::where('nama', 'SPSE')->firstOrFail();
        $level50 = LevelPengadaan::where('nama', '50-200jt')->firstOrFail();

        // P1: Pemohon mengajukan permohonan
        $res = $this->actingAs($pemohon, 'sanctum')->post('/api/v1/pemohon/permohonan', [
            'judul' => 'Oracle Happy Path',
            'estimasi_anggaran' => 120000000,
            'nomor_surat' => 'ORC/2026/001',
            'ringkasan_tujuan' => 'Uji jejak lengkap layanan',
            'file_dokumen' => $this->pdf('surat_permohonan.pdf'),
        ]);
        $res->assertStatus(201);
        $permohonan = Permohonan::where('nomor_surat', 'ORC/2026/001')->firstOrFail();

        // Perencanaan menetapkan MAK & menyetujui
        $this->actingAs($perencanaan, 'sanctum')
            ->postJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}/approve", [
                'mak_ids' => [$mak->id],
                'catatan' => 'MAK sesuai',
            ])
            ->assertStatus(200);

        // P2: PPK menyetujui permohonan
        $this->actingAs($ppk, 'sanctum')
            ->post("/api/v1/ppk/permohonan/{$permohonan->id}/approve", [
                'memo' => $this->pdf('memo_ppk.pdf'),
                'catatan' => 'Disetujui PPK',
            ])
            ->assertStatus(200);

        // P3: Bidang 2 menyetujui permohonan
        $this->actingAs($bidang2, 'sanctum')
            ->post("/api/v1/bidang-2/pengajuan/{$permohonan->id}/approve", [
                'file_memo' => $this->pdf('memo_bidang2.pdf'),
            ])
            ->assertStatus(200);

        $pMak = PermohonanMak::where('permohonan_id', $permohonan->id)->firstOrFail();

        // G1: PPBJ membuat draft pengadaan lalu submit ke reviewer
        $this->actingAs($ppbj, 'sanctum')
            ->post("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
                'items' => [
                    [
                        'permohonan_mak_id' => $pMak->id,
                        'jenis_id' => $jenis->id,
                        'metode_id' => $metode->id,
                        'level_id' => $level50->id,
                        'pp_id' => (string) $pp->id,
                        'dokumen' => $this->pdf('kak.pdf'),
                    ],
                ],
            ])
            ->assertStatus(201);

        $this->actingAs($ppbj, 'sanctum')
            ->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/submit")
            ->assertStatus(200);

        $pengadaan = Pengadaan::where('permohonan_id', $permohonan->id)->firstOrFail();

        // G2: PP menyetujui pengadaan (karena level 50-200jt)
        $this->actingAs($pp, 'sanctum')
            ->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/approve")
            ->assertStatus(200);

        // G3: PPK menyetujui pengadaan
        $this->actingAs($ppk, 'sanctum')
            ->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/approve")
            ->assertStatus(200);

        // G4: PPBJ input kontrak
        $this->actingAs($ppbj, 'sanctum')
            ->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/kontrak", [
                'tipe' => 'Kontrak',
                'nomor' => 'KTR/ORC/001',
                'tanggal' => now()->subDays(5)->toDateString(),
                'vendor_nama' => 'PT Oracle Vendor',
                'nominal_kontrak' => 115000000,
                'tanggal_jatuh_tempo' => now()->addDays(20)->toDateString(),
                'tanggal_reminder' => now()->addDays(15)->toDateString(),
                'dokumen_surat_kontrak' => $this->pdf('kontrak.pdf'),
                'dokumen_spk' => $this->pdf('spk.pdf'),
            ])
            ->assertStatus(201);

        // G5: Perlengkapan catat penerimaan barang
        $this->actingAs($perlengkapan, 'sanctum')
            ->post("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/penerimaan", [
                'tanggal_terima' => now()->subDays(3)->toDateString(),
                'dokumen_barang' => [$this->pdf('bast.pdf')],
                'dokumentasi_foto' => [$this->png('foto_barang.png')],
            ])
            ->assertStatus(201);

        // G6: PPBJ unggah dokumen tagihan & legalitas vendor
        $this->actingAs($ppbj, 'sanctum')
            ->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen-tagihan", [
                'dokumen_tagihan' => $this->pdf('tagihan.pdf'),
                'nominal' => 115000000,
            ])
            ->assertStatus(200);

        $this->actingAs($ppbj, 'sanctum')
            ->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/legalitas-vendor", [
                'dokumen_legalitas' => $this->pdf('legalitas.pdf'),
            ])
            ->assertStatus(200);

        // G7: PPK & Bidang 2 menyetujui pembayaran, lalu PPBJ meneruskan ke Keuangan
        $this->actingAs($ppk, 'sanctum')
            ->post("/api/v1/ppk/pengajuan/{$pengadaan->id}/pembayaran/approve", [
                'memo' => $this->pdf('memo_bayar_ppk.pdf'),
                'catatan' => 'Pembayaran disetujui PPK',
            ])
            ->assertStatus(200);

        $this->actingAs($bidang2, 'sanctum')
            ->post("/api/v1/bidang-2/pengadaan/{$pengadaan->id}/pembayaran/approve", [
                'memo' => $this->pdf('memo_bayar_bidang2.pdf'),
                'catatan' => 'Pembayaran disetujui Bidang 2',
            ])
            ->assertStatus(200);

        $this->actingAs($ppbj, 'sanctum')
            ->postJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}/pembayaran/teruskan")
            ->assertStatus(200);

        // G8: Keuangan submit bukti bayar 3 kali terpisah
        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($keuangan, 'sanctum')
                ->post("/api/v1/keuangan/pengadaan/{$pengadaan->id}/bukti-bayar", [
                    'tanggal_pembayaran' => now()->subDays(4 - $i)->toDateString(),
                    'bukti_bayar' => [$this->pdf("bukti_{$i}.pdf")],
                ])
                ->assertStatus(201);
        }

        $trace = $this->recordTrace($permohonan);

        // Pastikan seluruh rantai dasar terbentuk
        $this->assertSame('disetujui', $trace['permohonan_status']);
        $this->assertSame(['selesai'], $trace['pengadaan_statuses']);
        $this->assertSame(['selesai'], $trace['pembayaran_statuses']);
        $this->assertSame(['selesai'], $trace['rencana_statuses']);
        $this->assertCount(18, $trace['histories']);
        $this->assertCount(9, $trace['approvals']);
        $this->assertCount(15, $trace['dokumens']);
    }

    /**
     * Helper menjalankan alur permohonan sampai tahap Perencanaan selesai.
     */
    private function seedViaHttpToPerencanaan(string $nomorSurat): Permohonan
    {
        $pemohon = $this->user('jurusan@pnj.ac.id');
        $perencanaan = $this->user('perencanaan@pnj.ac.id');
        $mak = Mak::where('kode', '532111')->firstOrFail();

        $this->actingAs($pemohon, 'sanctum')->post('/api/v1/pemohon/permohonan', [
            'judul' => "Oracle {$nomorSurat}",
            'estimasi_anggaran' => 120000000,
            'nomor_surat' => $nomorSurat,
            'ringkasan_tujuan' => 'Uji cabang layanan',
            'file_dokumen' => $this->pdf('surat_permohonan.pdf'),
        ])->assertStatus(201);

        $permohonan = Permohonan::where('nomor_surat', $nomorSurat)->firstOrFail();

        $this->actingAs($perencanaan, 'sanctum')
            ->postJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}/approve", [
                'mak_ids' => [$mak->id],
                'catatan' => 'MAK sesuai',
            ])
            ->assertStatus(200);

        return $permohonan->fresh();
    }

    public function test_permohonan_ditolak_ppk(): void
    {
        Storage::fake('local');
        Mail::fake();

        $permohonan = $this->seedViaHttpToPerencanaan('ORC/CABANG/01');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');

        $this->actingAs($ppk, 'sanctum')
            ->postJson("/api/v1/ppk/permohonan/{$permohonan->id}/reject", [
                'alasan' => 'RAB perlu diperbaiki',
            ])
            ->assertStatus(200);

        $trace = $this->recordTrace($permohonan);
        $this->assertSame('ditolak', $trace['permohonan_status']);
    }

    public function test_permohonan_ditolak_bidang2(): void
    {
        Storage::fake('local');
        Mail::fake();

        $permohonan = $this->seedViaHttpToPerencanaan('ORC/CABANG/02');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $bidang2 = $this->user('bidang2@pnj.ac.id');

        $this->actingAs($ppk, 'sanctum')
            ->post("/api/v1/ppk/permohonan/{$permohonan->id}/approve", [
                'memo' => $this->pdf('memo_ppk.pdf'),
                'catatan' => 'OK',
            ])
            ->assertStatus(200);

        $this->actingAs($bidang2, 'sanctum')
            ->postJson("/api/v1/bidang-2/pengajuan/{$permohonan->id}/reject", [
                'alasan' => 'Anggaran belum prioritas',
            ])
            ->assertStatus(200);

        $trace = $this->recordTrace($permohonan);
        $this->assertSame('ditolak', $trace['permohonan_status']);
    }

    public function test_pengadaan_ditolak_pp_lalu_revisi(): void
    {
        Storage::fake('local');
        Mail::fake();

        $permohonan = $this->seedViaHttpToPerencanaan('ORC/CABANG/03');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $bidang2 = $this->user('bidang2@pnj.ac.id');
        $ppbj = $this->user('ppbj@pnj.ac.id');
        $pp = $this->user('pp@pnj.ac.id');

        $this->actingAs($ppk, 'sanctum')->post("/api/v1/ppk/permohonan/{$permohonan->id}/approve", [
            'memo' => $this->pdf('memo_ppk.pdf'),
        ])->assertStatus(200);
        $this->actingAs($bidang2, 'sanctum')->post("/api/v1/bidang-2/pengajuan/{$permohonan->id}/approve", [
            'file_memo' => $this->pdf('memo_bidang2.pdf'),
        ])->assertStatus(200);

        $pMak = PermohonanMak::where('permohonan_id', $permohonan->id)->firstOrFail();
        $jenis = JenisPengadaan::where('nama', 'Barang')->firstOrFail();
        $metode = MetodePengadaan::where('nama', 'SPSE')->firstOrFail();
        $level50 = LevelPengadaan::where('nama', '50-200jt')->firstOrFail();

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [[
                'permohonan_mak_id' => $pMak->id,
                'jenis_id' => $jenis->id,
                'metode_id' => $metode->id,
                'level_id' => $level50->id,
                'pp_id' => (string) $pp->id,
                'dokumen' => $this->pdf('kak_v1.pdf'),
            ]],
        ])->assertStatus(201);
        $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/submit")->assertStatus(200);

        $pengadaan = Pengadaan::where('permohonan_id', $permohonan->id)->firstOrFail();

        $this->actingAs($pp, 'sanctum')->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/reject", [
            'catatan' => 'Spesifikasi teknis kurang lengkap',
        ])->assertStatus(200);

        $this->actingAs($ppbj, 'sanctum')->put("/api/v1/ppbj/pengadaan/{$pengadaan->id}", [
            'permohonan_mak_id' => $pMak->id,
            'jenis_id' => $jenis->id,
            'metode_id' => $metode->id,
            'level_id' => $level50->id,
            'dokumen' => $this->pdf('kak_v2.pdf'),
        ])->assertStatus(200);

        $this->actingAs($pp, 'sanctum')->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/approve")->assertStatus(200);

        $trace = $this->recordTrace($permohonan);
        $this->assertSame(['diteruskan'], $trace['pengadaan_statuses']);
    }

    public function test_pengadaan_ditolak_ppk(): void
    {
        Storage::fake('local');
        Mail::fake();

        $permohonan = $this->seedViaHttpToPerencanaan('ORC/CABANG/04');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $bidang2 = $this->user('bidang2@pnj.ac.id');
        $ppbj = $this->user('ppbj@pnj.ac.id');
        $pp = $this->user('pp@pnj.ac.id');

        $this->actingAs($ppk, 'sanctum')->post("/api/v1/ppk/permohonan/{$permohonan->id}/approve", [
            'memo' => $this->pdf('memo_ppk.pdf'),
        ])->assertStatus(200);
        $this->actingAs($bidang2, 'sanctum')->post("/api/v1/bidang-2/pengajuan/{$permohonan->id}/approve", [
            'file_memo' => $this->pdf('memo_bidang2.pdf'),
        ])->assertStatus(200);

        $pMak = PermohonanMak::where('permohonan_id', $permohonan->id)->firstOrFail();
        $jenis = JenisPengadaan::where('nama', 'Barang')->firstOrFail();
        $metode = MetodePengadaan::where('nama', 'SPSE')->firstOrFail();
        $level50 = LevelPengadaan::where('nama', '50-200jt')->firstOrFail();

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [[
                'permohonan_mak_id' => $pMak->id,
                'jenis_id' => $jenis->id,
                'metode_id' => $metode->id,
                'level_id' => $level50->id,
                'pp_id' => (string) $pp->id,
                'dokumen' => $this->pdf('kak.pdf'),
            ]],
        ])->assertStatus(201);
        $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/submit")->assertStatus(200);

        $pengadaan = Pengadaan::where('permohonan_id', $permohonan->id)->firstOrFail();
        $this->actingAs($pp, 'sanctum')->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/approve")->assertStatus(200);
        $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/reject", [
            'alasan' => 'HPS belum wajar',
        ])->assertStatus(200);

        $trace = $this->recordTrace($permohonan);
        $this->assertSame(['ditolak'], $trace['pengadaan_statuses']);
    }

    public function test_pembayaran_perlu_revisi_lalu_ajukan_ulang(): void
    {
        Storage::fake('local');
        Mail::fake();

        $permohonan = $this->seedViaHttpToPerencanaan('ORC/CABANG/05');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $bidang2 = $this->user('bidang2@pnj.ac.id');
        $ppbj = $this->user('ppbj@pnj.ac.id');
        $pp = $this->user('pp@pnj.ac.id');
        $perlengkapan = $this->user('perlengkapan@pnj.ac.id');

        $this->actingAs($ppk, 'sanctum')->post("/api/v1/ppk/permohonan/{$permohonan->id}/approve", [
            'memo' => $this->pdf('memo_ppk.pdf'),
        ])->assertStatus(200);
        $this->actingAs($bidang2, 'sanctum')->post("/api/v1/bidang-2/pengajuan/{$permohonan->id}/approve", [
            'file_memo' => $this->pdf('memo_bidang2.pdf'),
        ])->assertStatus(200);

        $pMak = PermohonanMak::where('permohonan_id', $permohonan->id)->firstOrFail();
        $jenis = JenisPengadaan::where('nama', 'Barang')->firstOrFail();
        $metode = MetodePengadaan::where('nama', 'SPSE')->firstOrFail();
        $level50 = LevelPengadaan::where('nama', '50-200jt')->firstOrFail();

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [[
                'permohonan_mak_id' => $pMak->id,
                'jenis_id' => $jenis->id,
                'metode_id' => $metode->id,
                'level_id' => $level50->id,
                'pp_id' => (string) $pp->id,
                'dokumen' => $this->pdf('kak.pdf'),
            ]],
        ])->assertStatus(201);
        $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/submit")->assertStatus(200);

        $pengadaan = Pengadaan::where('permohonan_id', $permohonan->id)->firstOrFail();
        $this->actingAs($pp, 'sanctum')->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/approve")->assertStatus(200);
        $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/approve")->assertStatus(200);

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/kontrak", [
            'tipe' => 'Kontrak',
            'nomor' => 'KTR/CBG/05',
            'tanggal' => now()->subDays(5)->toDateString(),
            'vendor_nama' => 'PT Cabang Vendor',
            'nominal_kontrak' => 110000000,
            'tanggal_jatuh_tempo' => now()->addDays(20)->toDateString(),
            'tanggal_reminder' => now()->addDays(15)->toDateString(),
            'dokumen_surat_kontrak' => $this->pdf('kontrak.pdf'),
        ])->assertStatus(201);

        $this->actingAs($perlengkapan, 'sanctum')->post("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/penerimaan", [
            'tanggal_terima' => now()->subDays(3)->toDateString(),
            'dokumen_barang' => [$this->pdf('bast.pdf')],
            'dokumentasi_foto' => [$this->png('foto.png')],
        ])->assertStatus(201);

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen-tagihan", [
            'dokumen_tagihan' => $this->pdf('tagihan_v1.pdf'),
            'nominal' => 110000000,
        ])->assertStatus(200);
        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/legalitas-vendor", [
            'dokumen_legalitas' => $this->pdf('legalitas.pdf'),
        ])->assertStatus(200);

        // PPK menolak pembayaran
        $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/pembayaran/reject", [
            'alasan' => 'Faktur pajak belum dilampirkan',
        ])->assertStatus(200);

        // PPBJ upload ulang tagihan -> ajukan ulang -> PPK & Bidang 2 setuju
        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen-tagihan", [
            'dokumen_tagihan' => $this->pdf('tagihan_v2.pdf'),
            'nominal' => 110000000,
        ])->assertStatus(200);
        $this->actingAs($ppk, 'sanctum')->post("/api/v1/ppk/pengajuan/{$pengadaan->id}/pembayaran/approve", [
            'memo' => $this->pdf('memo_ppk_v2.pdf'),
        ])->assertStatus(200);
        $this->actingAs($bidang2, 'sanctum')->post("/api/v1/bidang-2/pengadaan/{$pengadaan->id}/pembayaran/approve", [
            'memo' => $this->pdf('memo_b2_v2.pdf'),
        ])->assertStatus(200);

        $trace = $this->recordTrace($permohonan);
        $this->assertSame(['disetujui'], $trace['pembayaran_statuses']);
    }

    public function test_seeder_scenarios_match_oracle(): void
    {
        Storage::fake('local');
        Mail::fake();

        $this->seed(PermohonanPengadaanSeeder::class);

        foreach (PermohonanPengadaanSeeder::scenarios() as $scenario) {
            $kode = (string) $scenario['kode'];
            $permohonan = Permohonan::where('nomor_surat', $scenario['nomor_surat'])->firstOrFail();
            $seederTrace = $this->recordTrace($permohonan);

            // S06 punya 3 paket berbeda: uji permohonan-level + masing-masing paket vs oracle
            if ($kode === 'S06') {
                $oracle = $this->runHttpOracleMultiPaket('ORC/S06', $scenario['pengadaans']);
                $this->assertTracesMatch($kode, $oracle, $seederTrace);

                continue;
            }

            $paket = $scenario['pengadaans'][0] ?? null;
            $oracle = $this->runHttpOracleUntil(
                "ORC/{$kode}",
                (string) $scenario['permohonan_target'],
                $paket['level'] ?? null,
                $paket['target'] ?? null,
                (int) ($paket['keuangan_submits'] ?? 1)
            );

            $this->assertTracesMatch($kode, $oracle, $seederTrace);
        }
    }

    /**
     * Membandingkan trace seeder terhadap trace oracle dan mencetak tuple pertama yang berbeda bila gagal.
     *
     * @param  array<string, mixed>  $oracle
     * @param  array<string, mixed>  $seeder
     */
    private function assertTracesMatch(string $kode, array $oracle, array $seeder): void
    {
        $this->assertSame($oracle['permohonan_status'], $seeder['permohonan_status'], "[{$kode}] permohonan_status tidak cocok.");
        $this->assertSame($oracle['pengadaan_statuses'], $seeder['pengadaan_statuses'], "[{$kode}] pengadaan_statuses tidak cocok.");
        $this->assertSame($oracle['pembayaran_statuses'], $seeder['pembayaran_statuses'], "[{$kode}] pembayaran_statuses tidak cocok.");
        $this->assertSame($oracle['rencana_statuses'], $seeder['rencana_statuses'], "[{$kode}] rencana_statuses tidak cocok.");

        $this->assertFirstTupleMatch("{$kode}.histories", $oracle['histories'], $seeder['histories']);
        $this->assertFirstTupleMatch("{$kode}.approvals", $oracle['approvals'], $seeder['approvals']);

        $oracleDocs = $oracle['dokumens'];
        $seederDocs = $seeder['dokumens'];
        usort($oracleDocs, fn ($a, $b) => strcmp(json_encode($a), json_encode($b)));
        usort($seederDocs, fn ($a, $b) => strcmp(json_encode($a), json_encode($b)));
        $this->assertFirstTupleMatch("{$kode}.dokumens", $oracleDocs, $seederDocs);

        $oracleNotifs = collect($oracle['notifications'])->unique()->values()->all();
        $seederNotifs = collect($seeder['notifications'])->unique()->values()->all();
        usort($oracleNotifs, fn ($a, $b) => strcmp(json_encode($a), json_encode($b)));
        usort($seederNotifs, fn ($a, $b) => strcmp(json_encode($a), json_encode($b)));
        $this->assertFirstTupleMatch("{$kode}.notifications", $oracleNotifs, $seederNotifs);
    }

    /**
     * @param  list<array<int, mixed>>  $expected
     * @param  list<array<int, mixed>>  $actual
     */
    private function assertFirstTupleMatch(string $label, array $expected, array $actual): void
    {
        $max = max(count($expected), count($actual));
        for ($i = 0; $i < $max; $i++) {
            $expTuple = $expected[$i] ?? null;
            $actTuple = $actual[$i] ?? null;
            if ($expTuple !== $actTuple) {
                $this->fail(sprintf(
                    '[%s] Tuple pertama berbeda pada indeks %d. Expected: %s | Actual: %s',
                    $label,
                    $i,
                    json_encode($expTuple, JSON_UNESCAPED_SLASHES),
                    json_encode($actTuple, JSON_UNESCAPED_SLASHES)
                ));
            }
        }
        $this->assertSame($expected, $actual, "[{$label}]");
    }

    /**
     * @param  list<array<string, mixed>>  $pakets
     * @return array<string, mixed>
     */
    private function runHttpOracleMultiPaket(string $nomorSurat, array $pakets): array
    {
        $permohonan = $this->runHttpPermohonanUntil($nomorSurat, LifecycleSpec::STAGE_P3);
        $pMak = PermohonanMak::where('permohonan_id', $permohonan->id)->firstOrFail();
        $ppbj = $this->user('ppbj@pnj.ac.id');
        $pp = $this->user('pp@pnj.ac.id');
        $jenis = JenisPengadaan::where('nama', 'Barang')->firstOrFail();
        $metode = MetodePengadaan::where('nama', 'SPSE')->firstOrFail();

        $items = [];
        foreach ($pakets as $paket) {
            $level = LevelPengadaan::where('nama', $paket['level'])->firstOrFail();
            $items[] = [
                'permohonan_mak_id' => $pMak->id,
                'jenis_id' => $jenis->id,
                'metode_id' => $metode->id,
                'level_id' => $level->id,
                'pp_id' => $level->perlu_review_pp ? (string) $pp->id : null,
                'dokumen' => $this->pdf('kak.pdf'),
            ];
        }

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => $items,
        ])->assertStatus(201);
        $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/submit")->assertStatus(200);

        $pengadaans = Pengadaan::where('permohonan_id', $permohonan->id)->orderBy('id')->get();
        foreach ($pakets as $idx => $paket) {
            $pengadaan = $pengadaans[$idx];
            if (($paket['target'] ?? '') === LifecycleSpec::STAGE_G2_TOLAK_REVISI) {
                $this->actingAs($pp, 'sanctum')->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/reject", [
                    'catatan' => 'Revisi spesifikasi',
                ])->assertStatus(200);
                $this->actingAs($ppbj, 'sanctum')->put("/api/v1/ppbj/pengadaan/{$pengadaan->id}", [
                    'permohonan_mak_id' => $pMak->id,
                    'jenis_id' => $jenis->id,
                    'metode_id' => $metode->id,
                    'level_id' => $pengadaan->level_id,
                    'dokumen' => $this->pdf('kak_v2.pdf'),
                ])->assertStatus(200);
                $this->actingAs($pp, 'sanctum')->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/approve")->assertStatus(200);
            }
        }

        return $this->recordTrace($permohonan);
    }

    /**
     * @return array<string, mixed>
     */
    private function runHttpOracleUntil(
        string $nomorSurat,
        string $permohonanTarget,
        ?string $levelName = null,
        ?string $pengadaanTarget = null,
        int $keuanganSubmits = 1
    ): array {
        $permohonan = $this->runHttpPermohonanUntil($nomorSurat, $permohonanTarget);
        if ($pengadaanTarget === null || $levelName === null) {
            return $this->recordTrace($permohonan);
        }

        $pMak = PermohonanMak::where('permohonan_id', $permohonan->id)->firstOrFail();
        $ppbj = $this->user('ppbj@pnj.ac.id');
        $pp = $this->user('pp@pnj.ac.id');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $bidang2 = $this->user('bidang2@pnj.ac.id');
        $perlengkapan = $this->user('perlengkapan@pnj.ac.id');
        $keuangan = $this->user('keuangan@pnj.ac.id');

        $jenis = JenisPengadaan::where('nama', 'Barang')->firstOrFail();
        $metode = MetodePengadaan::where('nama', 'SPSE')->firstOrFail();
        $level = LevelPengadaan::where('nama', $levelName)->firstOrFail();

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [[
                'permohonan_mak_id' => $pMak->id,
                'jenis_id' => $jenis->id,
                'metode_id' => $metode->id,
                'level_id' => $level->id,
                'pp_id' => $level->perlu_review_pp ? (string) $pp->id : null,
                'dokumen' => $this->pdf('kak.pdf'),
            ]],
        ])->assertStatus(201);
        $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/submit")->assertStatus(200);

        $pengadaan = Pengadaan::where('permohonan_id', $permohonan->id)->firstOrFail();
        if ($pengadaanTarget === LifecycleSpec::STAGE_G1) {
            return $this->recordTrace($permohonan);
        }

        if ($level->perlu_review_pp) {
            $this->actingAs($pp, 'sanctum')->postJson("/api/v1/pp/pengajuan/{$pengadaan->id}/approve")->assertStatus(200);
        }
        if ($pengadaanTarget === LifecycleSpec::STAGE_G2) {
            return $this->recordTrace($permohonan);
        }

        if ($pengadaanTarget === LifecycleSpec::STAGE_G3_TOLAK) {
            $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/reject", [
                'alasan' => 'HPS belum sesuai',
            ])->assertStatus(200);

            return $this->recordTrace($permohonan);
        }

        $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/approve")->assertStatus(200);
        if ($pengadaanTarget === LifecycleSpec::STAGE_G3) {
            return $this->recordTrace($permohonan);
        }

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/kontrak", [
            'tipe' => 'Kontrak',
            'nomor' => "KTR/{$nomorSurat}",
            'tanggal' => now()->subDays(5)->toDateString(),
            'vendor_nama' => 'PT Oracle Vendor',
            'nominal_kontrak' => 115000000,
            'tanggal_jatuh_tempo' => now()->addDays(20)->toDateString(),
            'tanggal_reminder' => now()->addDays(15)->toDateString(),
            'dokumen_surat_kontrak' => $this->pdf('kontrak.pdf'),
            'dokumen_spk' => $this->pdf('spk.pdf'),
        ])->assertStatus(201);
        if ($pengadaanTarget === LifecycleSpec::STAGE_G4) {
            return $this->recordTrace($permohonan);
        }

        $this->actingAs($perlengkapan, 'sanctum')->post("/api/v1/perlengkapan/pengadaan/{$pengadaan->id}/penerimaan", [
            'tanggal_terima' => now()->subDays(3)->toDateString(),
            'dokumen_barang' => [$this->pdf('bast.pdf')],
            'dokumentasi_foto' => [$this->png('foto.png')],
        ])->assertStatus(201);
        if ($pengadaanTarget === LifecycleSpec::STAGE_G5) {
            return $this->recordTrace($permohonan);
        }

        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen-tagihan", [
            'dokumen_tagihan' => $this->pdf('tagihan.pdf'),
            'nominal' => 115000000,
        ])->assertStatus(200);
        $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/legalitas-vendor", [
            'dokumen_legalitas' => $this->pdf('legalitas.pdf'),
        ])->assertStatus(200);
        if ($pengadaanTarget === LifecycleSpec::STAGE_G6) {
            return $this->recordTrace($permohonan);
        }

        if ($pengadaanTarget === LifecycleSpec::STAGE_G7_REVISI) {
            $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/pengajuan/{$pengadaan->id}/pembayaran/reject", [
                'alasan' => 'Faktur pajak kurang',
            ])->assertStatus(200);
            $this->actingAs($ppbj, 'sanctum')->post("/api/v1/ppbj/pengadaan/{$pengadaan->id}/dokumen-tagihan", [
                'dokumen_tagihan' => $this->pdf('tagihan_v2.pdf'),
                'nominal' => 115000000,
            ])->assertStatus(200);
        }

        $this->actingAs($ppk, 'sanctum')->post("/api/v1/ppk/pengajuan/{$pengadaan->id}/pembayaran/approve", [
            'memo' => $this->pdf('memo_bayar_ppk.pdf'),
        ])->assertStatus(200);
        $this->actingAs($bidang2, 'sanctum')->post("/api/v1/bidang-2/pengadaan/{$pengadaan->id}/pembayaran/approve", [
            'memo' => $this->pdf('memo_bayar_bidang2.pdf'),
        ])->assertStatus(200);

        if ($pengadaanTarget === LifecycleSpec::STAGE_G7 || $pengadaanTarget === LifecycleSpec::STAGE_G7_REVISI) {
            return $this->recordTrace($permohonan);
        }

        $this->actingAs($ppbj, 'sanctum')->postJson("/api/v1/ppbj/pengadaan/{$pengadaan->id}/pembayaran/teruskan")->assertStatus(200);
        if ($pengadaanTarget === LifecycleSpec::STAGE_G7_KEUANGAN) {
            return $this->recordTrace($permohonan);
        }

        for ($i = 1; $i <= $keuanganSubmits; $i++) {
            $this->actingAs($keuangan, 'sanctum')->post("/api/v1/keuangan/pengadaan/{$pengadaan->id}/bukti-bayar", [
                'tanggal_pembayaran' => now()->subDays(4 - $i)->toDateString(),
                'bukti_bayar' => [$this->pdf("bukti_{$i}.pdf")],
            ])->assertStatus(201);
        }

        return $this->recordTrace($permohonan);
    }

    private function runHttpPermohonanUntil(string $nomorSurat, string $target): Permohonan
    {
        $pemohon = $this->user('jurusan@pnj.ac.id');
        $perencanaan = $this->user('perencanaan@pnj.ac.id');
        $ppk = $this->user('ppk.blufisik@pnj.ac.id');
        $bidang2 = $this->user('bidang2@pnj.ac.id');
        $mak = Mak::where('kode', '532111')->firstOrFail();

        $this->actingAs($pemohon, 'sanctum')->post('/api/v1/pemohon/permohonan', [
            'judul' => "Oracle {$nomorSurat}",
            'estimasi_anggaran' => 120000000,
            'nomor_surat' => $nomorSurat,
            'ringkasan_tujuan' => 'Uji keselarasan oracle',
            'file_dokumen' => $this->pdf('surat_permohonan.pdf'),
        ])->assertStatus(201);

        $permohonan = Permohonan::where('nomor_surat', $nomorSurat)->firstOrFail();
        if ($target === LifecycleSpec::STAGE_P1) {
            return $permohonan->fresh();
        }

        $this->actingAs($perencanaan, 'sanctum')->postJson("/api/v1/perencanaan/pengajuan/{$permohonan->id}/approve", [
            'mak_ids' => [$mak->id],
            'catatan' => 'MAK sesuai',
        ])->assertStatus(200);

        if ($target === LifecycleSpec::STAGE_P2_TOLAK) {
            $this->actingAs($ppk, 'sanctum')->postJson("/api/v1/ppk/permohonan/{$permohonan->id}/reject", [
                'alasan' => 'RAB perlu diperbaiki',
            ])->assertStatus(200);

            return $permohonan->fresh();
        }

        $this->actingAs($ppk, 'sanctum')->post("/api/v1/ppk/permohonan/{$permohonan->id}/approve", [
            'memo' => $this->pdf('memo_ppk.pdf'),
        ])->assertStatus(200);
        if ($target === LifecycleSpec::STAGE_P2) {
            return $permohonan->fresh();
        }

        if ($target === LifecycleSpec::STAGE_P3_TOLAK) {
            $this->actingAs($bidang2, 'sanctum')->postJson("/api/v1/bidang-2/pengajuan/{$permohonan->id}/reject", [
                'alasan' => 'Belum prioritas',
            ])->assertStatus(200);

            return $permohonan->fresh();
        }

        $this->actingAs($bidang2, 'sanctum')->post("/api/v1/bidang-2/pengajuan/{$permohonan->id}/approve", [
            'file_memo' => $this->pdf('memo_bidang2.pdf'),
        ])->assertStatus(200);

        return $permohonan->fresh();
    }
}
