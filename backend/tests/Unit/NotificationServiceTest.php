<?php

namespace Tests\Unit;

use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_to_role_creates_notifications_for_all_users_in_role(): void
    {
        Mail::fake();
        $this->seed();

        $service = app(NotificationService::class);
        $sent = $service->sendToRole('PPBJ', 'Judul Uji', 'Pesan Uji', 'pengadaan', 1);

        $this->assertGreaterThan(0, $sent);
        $this->assertDatabaseHas('notifications', [
            'judul' => 'Judul Uji',
            'pesan' => 'Pesan Uji',
            'ref_type' => 'pengadaan',
            'ref_id' => 1,
        ]);
    }
}
