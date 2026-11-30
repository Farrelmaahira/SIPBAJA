<?php

namespace Tests\Feature\PPBJ;

use App\Models\Permohonan;
use App\Services\PermohonanService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PermohonanPengadaanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermohonanServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->seed([
            MasterDataSeeder::class,
            PermohonanPengadaanSeeder::class,
        ]);
    }

    public function test_get_permohonan_ppbj_list_mengembalikan_daftar_permohonan_dengan_relasi_lengkap(): void
    {
        $service = app(PermohonanService::class);
        $paginator = $service->paginatePermohonanPpbj();
        $result = $paginator->items();

        $this->assertNotEmpty($result);

        $first = $result[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('nomor_surat', $first);
        $this->assertArrayHasKey('judul', $first);
        $this->assertArrayHasKey('ringkasan_tujuan', $first);
        $this->assertArrayHasKey('unit_nama', $first);
        $this->assertArrayHasKey('estimasi_anggaran', $first);
        $this->assertArrayHasKey('revisi_ke', $first);
        $this->assertArrayHasKey('status', $first);
        $this->assertArrayHasKey('created_at', $first);
        $this->assertArrayHasKey('mak_list', $first);
        $this->assertArrayHasKey('jumlah_paket', $first);

        $this->assertIsInt($first['estimasi_anggaran']);
        $this->assertIsInt($first['revisi_ke']);
        $this->assertIsArray($first['mak_list']);
    }

    public function test_get_permohonan_ppbj_list_menangani_permohonan_tanpa_mak_dengan_aman(): void
    {
        $permohonan = Permohonan::first();
        $this->assertNotNull($permohonan);

        $service = app(PermohonanService::class);
        $paginator = $service->paginatePermohonanPpbj();

        foreach ($paginator->items() as $item) {
            $this->assertIsArray($item['mak_list']);
        }
    }
}
