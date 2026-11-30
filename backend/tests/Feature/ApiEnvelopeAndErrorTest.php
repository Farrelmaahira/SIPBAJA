<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ApiEnvelopeAndErrorTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_to_api_user_returns_401_envelope(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401)
            ->assertJson([
                'data' => null,
                'status' => 401,
            ])
            ->assertJsonStructure(['message', 'data', 'status']);
    }

    public function test_wrong_role_returns_403_envelope(): void
    {
        $pemohonRole = Role::factory()->create(['nama' => 'Pemohon']);
        $user = User::factory()->create(['role_id' => $pemohonRole->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/admin/dashboard');

        $response->assertStatus(403)
            ->assertExactJson([
                'message' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
                'data' => null,
                'status' => 403,
            ]);
    }

    public function test_missing_model_id_returns_404_envelope_without_leaking_model_class(): void
    {
        $pemohonRole = Role::factory()->create(['nama' => 'Pemohon']);
        $user = User::factory()->create(['role_id' => $pemohonRole->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/pemohon/permohonan/999999');

        $response->assertStatus(404)
            ->assertExactJson([
                'message' => 'Data tidak ditemukan.',
                'data' => null,
                'status' => 404,
            ]);

        $this->assertStringNotContainsString('App\\Models', (string) $response->json('message'));
    }

    public function test_validation_failure_returns_422_envelope_with_data_errors(): void
    {
        $response = $this->postJson('/api/v1/login', []);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Validasi gagal.',
                'status' => 422,
            ])
            ->assertJsonStructure([
                'message',
                'data' => ['errors'],
                'status',
            ]);
    }

    public function test_resolve_per_page_clamps_and_falls_back_to_default(): void
    {
        $helper = new class
        {
            use ApiResponse;

            public function perPage(Request $request, int $default = 10, int $max = 100): int
            {
                return $this->resolvePerPage($request, $default, $max);
            }

            public function paginate(LengthAwarePaginator $paginator, string $message, ?callable $mapper = null, array $extra = []): JsonResponse
            {
                return $this->paginatedResponse($paginator, $message, $mapper, $extra);
            }
        };

        $this->assertSame(100, $helper->perPage(Request::create('/test', 'GET', ['per_page' => '999'])));
        $this->assertSame(10, $helper->perPage(Request::create('/test', 'GET', ['per_page' => '0'])));
        $this->assertSame(10, $helper->perPage(Request::create('/test', 'GET', ['per_page' => 'abc'])));
        $this->assertSame(10, $helper->perPage(Request::create('/test', 'GET', ['per_page' => '-5'])));
        $this->assertSame(25, $helper->perPage(Request::create('/test', 'GET', ['per_page' => '25'])));

        $items = collect([['id' => 1], ['id' => 2]]);
        $paginator = new LengthAwarePaginator($items, 12, 2, 2, ['path' => '/api/v1/items']);
        $json = $helper->paginate(
            $paginator,
            'Daftar item.',
            fn (array $item): array => ['item_id' => $item['id']],
            ['summary' => ['total_all' => 12]]
        );

        $this->assertSame(200, $json->getStatusCode());
        $payload = $json->getData(true);
        $this->assertSame('Daftar item.', $payload['message']);
        $this->assertSame([['item_id' => 1], ['item_id' => 2]], $payload['data']);
        $this->assertSame(200, $payload['status']);
        $this->assertSame(['total_all' => 12], $payload['summary']);
        $this->assertSame([
            'current_page' => 2,
            'per_page' => 2,
            'total' => 12,
            'last_page' => 6,
            'from' => 3,
            'to' => 4,
        ], $payload['meta']);
        $this->assertArrayHasKey('first', $payload['links']);
        $this->assertArrayHasKey('prev', $payload['links']);
        $this->assertArrayHasKey('next', $payload['links']);
        $this->assertArrayHasKey('last', $payload['links']);
    }

    public function test_notification_casts_created_at_and_read_at_as_datetime(): void
    {
        $notification = new Notification;
        $notification->created_at = '2026-11-30 10:00:00';
        $notification->read_at = '2026-11-30 11:00:00';

        $this->assertInstanceOf(Carbon::class, $notification->created_at);
        $this->assertInstanceOf(Carbon::class, $notification->read_at);
    }
}
