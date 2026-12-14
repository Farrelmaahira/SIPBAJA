<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\LevelPengadaan;
use App\Models\Mak;
use App\Models\MetodePengadaan;
use App\Models\Notification;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\PermohonanMak;
use App\Models\Role;
use App\Models\StatusHistory;
use App\Models\Unit;
use App\Models\User;
use App\Services\PembayaranService;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QaFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $ppbj;

    private Permohonan $permohonan;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');

        $this->ppbj = $this->userWithRole('PPBJ');
        $unit = Unit::firstOrCreate(['nama' => 'Unit QA']);
        $this->permohonan = Permohonan::create([
            'unit_id' => $unit->id,
            'created_by' => $this->ppbj->id,
            'nomor_surat' => 'QA-001',
            'judul' => 'Permohonan QA',
            'ringkasan_tujuan' => 'Uji QA',
            'estimasi_anggaran' => 1000000,
            'status' => 'disetujui',
        ]);
    }

    public function test_ppbj_can_preview_surat_permohonan_stored_with_full_path(): void
    {
        Storage::disk('local')->put('dokumen/permohonan/SURAT.pdf', '%PDF-1.4 qa');
        $dokumen = Dokumen::create([
            'ref_type' => 'permohonan',
            'ref_id' => $this->permohonan->id,
            'tipe_dokumen' => 'surat_permohonan',
            'versi' => 1,
            'nama_asli' => 'SURAT.pdf',
            'nama_hash' => 'dokumen/permohonan/SURAT.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 11,
            'uploaded_by' => $this->ppbj->id,
        ]);

        $this->actingAs($this->ppbj)
            ->get("/api/v1/ppbj/permohonan/{$this->permohonan->id}/dokumen?dokumen_id={$dokumen->id}&disposition=inline")
            ->assertOk();
    }

    public function test_ppbj_pengadaan_list_is_ordered_by_latest_status_update(): void
    {
        $lama = $this->createPengadaan(['created_at' => now()->subDays(10)]);
        $baru = $this->createPengadaan(['created_at' => now()->subDay()]);
        StatusHistory::create([
            'ref_type' => 'pengadaan',
            'ref_id' => $lama->id,
            'status_lama' => 'menunggu_review',
            'status_baru' => 'disetujui',
            'actor_id' => $this->ppbj->id,
            'created_at' => now(),
        ]);

        $this->actingAs($this->ppbj)
            ->getJson('/api/v1/ppbj/pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.id', $lama->id)
            ->assertJsonPath('data.1.id', $baru->id);
    }

    public function test_perlengkapan_is_notified_once_when_contract_is_first_saved(): void
    {
        $perlengkapan = $this->userWithRole('Perlengkapan');
        $pengadaan = $this->createPengadaan();
        $data = ['vendor_nama' => 'CV QA', 'nominal_kontrak' => 900000, 'tanggal_reminder' => '2027-01-10'];
        $service = app(PembayaranService::class);

        $service->simpanAtauPerbaruiKontrak($pengadaan, $data, null, $this->ppbj);
        $service->simpanAtauPerbaruiKontrak($pengadaan->fresh(), $data, null, $this->ppbj);

        $this->assertSame(1, Notification::where('user_id', $perlengkapan->id)->where('ref_id', $pengadaan->id)->count());
    }

    public function test_perlengkapan_list_flags_whether_penerimaan_exists(): void
    {
        $perlengkapan = $this->userWithRole('Perlengkapan');
        $this->createPengadaan();

        $this->actingAs($perlengkapan)
            ->getJson('/api/v1/perlengkapan/pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.has_penerimaan', false);
    }

    private function userWithRole(string $nama): User
    {
        return User::factory()->create(['role_id' => Role::firstOrCreate(['nama' => $nama])->id]);
    }

    /** @param array<string, mixed> $attributes */
    private function createPengadaan(array $attributes = []): Pengadaan
    {
        $this->seed(MasterDataSeeder::class);
        $permohonanMak = PermohonanMak::firstOrCreate(
            ['permohonan_id' => $this->permohonan->id],
            ['mak_id' => Mak::query()->value('id'), 'ditentukan_oleh' => $this->ppbj->id]
        );

        $pengadaan = new Pengadaan;
        $pengadaan->forceFill(array_merge([
            'permohonan_id' => $this->permohonan->id,
            'permohonan_mak_id' => $permohonanMak->id,
            'jenis_id' => JenisPengadaan::query()->value('id'),
            'metode_id' => MetodePengadaan::query()->value('id'),
            'level_id' => LevelPengadaan::query()->value('id'),
            'status' => 'disetujui',
        ], $attributes));
        $pengadaan->save();

        return $pengadaan;
    }
}
