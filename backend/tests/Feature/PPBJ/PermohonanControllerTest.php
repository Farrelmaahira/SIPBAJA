<?php

namespace Tests\Feature\PPBJ;

use App\Models\Dokumen;
use App\Models\JenisPengadaan;
use App\Models\LevelPengadaan;
use App\Models\MetodePengadaan;
use App\Models\Pengadaan;
use App\Models\Permohonan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PermohonanPengadaanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermohonanControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $ppbjUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed([
            MasterDataSeeder::class,
            PermohonanPengadaanSeeder::class,
        ]);

        $this->ppbjUser = User::whereHas('Role', fn ($q) => $q->where('nama', 'PPBJ'))->firstOrFail();
    }

    public function test_index_mengembalikan_daftar_permohonan_untuk_ppbj(): void
    {
        $response = $this->actingAs($this->ppbjUser)->getJson('/api/v1/ppbj/permohonan?per_page=999');

        $response->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonPath('meta.per_page', 100)
            ->assertJsonStructure([
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'nomor_surat',
                        'judul',
                        'ringkasan_tujuan',
                        'unit_nama',
                        'estimasi_anggaran',
                        'nilai_pengadaan',
                        'nominal',
                        'revisi_ke',
                        'status',
                        'created_at',
                        'mak_list',
                        'jumlah_paket',
                    ],
                ],
                'meta' => ['current_page', 'per_page', 'total', 'last_page', 'from', 'to'],
                'links' => ['first', 'prev', 'next', 'last'],
                'filters',
                'status',
            ]);

        $first = $response->json('data.0');
        $this->assertIsInt($first['estimasi_anggaran']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', $first['created_at']);
    }

    public function test_show_mengembalikan_detail_permohonan_beserta_split_context(): void
    {
        $permohonan = Permohonan::where('nomor_surat', 'PRM-PPBJ-001')->firstOrFail();

        $response = $this->actingAs($this->ppbjUser)->getJson("/api/v1/ppbj/permohonan/{$permohonan->id}");

        $response->assertOk()
            ->assertJsonPath('status', 200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'nomor_surat',
                    'judul',
                    'bisa_dipecah',
                    'sudah_dikunci',
                    'sisa_anggaran',
                    'available_mak',
                    'reference_data' => ['jenis', 'metode', 'level'],
                    'dokumen_list',
                ],
                'status',
            ]);

        $data = $response->json('data');
        $this->assertTrue($data['bisa_dipecah']);
        $this->assertFalse($data['sudah_dikunci']);
        $this->assertIsInt($data['estimasi_anggaran']);
        $this->assertIsInt($data['sisa_anggaran']);
        $this->assertIsArray($data['available_mak']);
        $this->assertNotEmpty($data['available_mak']);
    }

    public function test_non_ppbj_user_dilarang_mengakses_detail_permohonan(): void
    {
        $nonPpbjUser = User::whereHas('Role', fn ($q) => $q->where('nama', 'Pemohon'))->firstOrFail();
        $permohonan = Permohonan::firstOrFail();

        $response = $this->actingAs($nonPpbjUser)->getJson("/api/v1/ppbj/permohonan/{$permohonan->id}");

        $response->assertForbidden();
    }

    public function test_show_mengembalikan_download_url_dengan_prefix_ppbj(): void
    {
        $permohonan = Permohonan::where('nomor_surat', 'PRM-PPBJ-001')->firstOrFail();

        $response = $this->actingAs($this->ppbjUser)->getJson("/api/v1/ppbj/permohonan/{$permohonan->id}");

        $response->assertOk();
        $dokumenList = $response->json('data.dokumen_list');
        $this->assertNotEmpty($dokumenList);
        $this->assertStringStartsWith("/api/v1/ppbj/permohonan/{$permohonan->id}/dokumen", $dokumenList[0]['download_url']);
    }

    public function test_download_dokumen_berhasil_diakses_oleh_ppbj(): void
    {
        Storage::fake('local');
        $permohonan = Permohonan::where('nomor_surat', 'PRM-PPBJ-001')->firstOrFail();
        $dokumen = Dokumen::where('ref_id', $permohonan->id)->where('ref_type', 'permohonan')->firstOrFail();

        $fakePath = 'dokumen/permohonan/'.basename($dokumen->nama_hash);
        Storage::disk('local')->put($fakePath, 'dummy pdf content');

        $response = $this->actingAs($this->ppbjUser)->get("/api/v1/ppbj/permohonan/{$permohonan->id}/dokumen?dokumen_id={$dokumen->id}&disposition=inline");

        $response->assertOk();
    }

    public function test_store_draft_menolak_jika_dokumen_kosong_dan_tidak_menyimpan_pengadaan_lain_yang_lengkap(): void
    {
        Storage::fake('public');
        $permohonan = Permohonan::where('nomor_surat', 'PRM-PPBJ-001')->with('PermohonanMak')->firstOrFail();
        $pm = $permohonan->PermohonanMak->firstOrFail();
        $jenisId = JenisPengadaan::firstOrFail()->id;
        $metodeId = MetodePengadaan::firstOrFail()->id;
        $levelId = LevelPengadaan::firstOrFail()->id;

        $countBefore = Pengadaan::where('permohonan_id', $permohonan->id)->count();

        $response = $this->actingAs($this->ppbjUser)->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => $levelId,
                    'dokumen' => UploadedFile::fake()->create('lengkap.pdf', 10, 'application/pdf'),
                ],
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => $levelId,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('data.errors', fn (array $errors): bool => ($errors['items.1.dokumen'][0] ?? null) === 'Dokumen pengadaan wajib diunggah.');

        $this->assertSame($countBefore, Pengadaan::where('permohonan_id', $permohonan->id)->count());
    }

    public function test_store_draft_menolak_jika_salah_satu_field_kosong_dan_tidak_menyimpan_apapun(): void
    {
        Storage::fake('public');
        $permohonan = Permohonan::where('nomor_surat', 'PRM-PPBJ-001')->with('PermohonanMak')->firstOrFail();
        $pm = $permohonan->PermohonanMak->firstOrFail();
        $jenisId = JenisPengadaan::firstOrFail()->id;
        $metodeId = MetodePengadaan::firstOrFail()->id;
        $levelId = LevelPengadaan::firstOrFail()->id;

        $countBefore = Pengadaan::where('permohonan_id', $permohonan->id)->count();

        $response = $this->actingAs($this->ppbjUser)->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => $levelId,
                    'dokumen' => UploadedFile::fake()->create('lengkap.pdf', 10, 'application/pdf'),
                ],
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => '',
                    'dokumen' => UploadedFile::fake()->create('lengkap2.pdf', 10, 'application/pdf'),
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('data.errors', fn (array $errors): bool => ($errors['items.1.level_id'][0] ?? null) === 'Tingkat level pengadaan wajib dipilih.');

        $this->assertSame($countBefore, Pengadaan::where('permohonan_id', $permohonan->id)->count());
    }

    public function test_store_draft_berhasil_jika_semua_pengadaan_lengkap(): void
    {
        Storage::fake('public');
        $permohonan = Permohonan::where('nomor_surat', 'PRM-PPBJ-001')->with('PermohonanMak')->firstOrFail();
        $pm = $permohonan->PermohonanMak->firstOrFail();
        $jenisId = JenisPengadaan::firstOrFail()->id;
        $metodeId = MetodePengadaan::firstOrFail()->id;
        $levelId = LevelPengadaan::firstOrFail()->id;

        $countBefore = Pengadaan::where('permohonan_id', $permohonan->id)->count();

        $response = $this->actingAs($this->ppbjUser)->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => $levelId,
                    'dokumen' => UploadedFile::fake()->create('paket1.pdf', 10, 'application/pdf'),
                ],
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => $levelId,
                    'dokumen' => UploadedFile::fake()->create('paket2.pdf', 10, 'application/pdf'),
                ],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertSame($countBefore + 2, Pengadaan::where('permohonan_id', $permohonan->id)->count());
    }

    public function test_store_draft_level_50_200jt_wajib_pilih_pp_dan_atomik(): void
    {
        Storage::fake('public');
        $permohonan = Permohonan::where('nomor_surat', 'PRM-PPBJ-001')->with('PermohonanMak')->firstOrFail();
        $pm = $permohonan->PermohonanMak->firstOrFail();
        $jenisId = JenisPengadaan::firstOrFail()->id;
        $metodeId = MetodePengadaan::firstOrFail()->id;
        $level50to200 = LevelPengadaan::where('perlu_review_pp', true)
            ->orWhere('nama', 'like', '%50-200%')
            ->firstOrFail();

        $countBefore = Pengadaan::where('permohonan_id', $permohonan->id)->count();

        $failRes = $this->actingAs($this->ppbjUser)->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => LevelPengadaan::where('id', '!=', $level50to200->id)->firstOrFail()->id,
                    'dokumen' => UploadedFile::fake()->create('paket1.pdf', 10, 'application/pdf'),
                ],
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => $level50to200->id,
                    'pp_id' => '',
                    'dokumen' => UploadedFile::fake()->create('paket2.pdf', 10, 'application/pdf'),
                ],
            ],
        ]);

        $failRes->assertStatus(422)
            ->assertJsonPath('data.errors', fn (array $errors): bool => ($errors['items.1.pp_id'][0] ?? null) === 'Penanggung jawab PP wajib dipilih untuk level 50 - 200 Juta.');

        $this->assertSame($countBefore, Pengadaan::where('permohonan_id', $permohonan->id)->count());

        $okRes = $this->actingAs($this->ppbjUser)->postJson("/api/v1/ppbj/permohonan/{$permohonan->id}/pengadaan/draft", [
            'items' => [
                [
                    'permohonan_mak_id' => $pm->id,
                    'jenis_id' => $jenisId,
                    'metode_id' => $metodeId,
                    'level_id' => $level50to200->id,
                    'pp_id' => 'pp_otomatis',
                    'dokumen' => UploadedFile::fake()->create('paket2.pdf', 10, 'application/pdf'),
                ],
            ],
        ]);

        $okRes->assertStatus(201);
        $this->assertSame($countBefore + 1, Pengadaan::where('permohonan_id', $permohonan->id)->count());
    }
}
