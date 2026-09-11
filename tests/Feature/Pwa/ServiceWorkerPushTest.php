<?php

namespace Tests\Feature\Pwa;

use Tests\TestCase;

class ServiceWorkerPushTest extends TestCase
{
    public function test_service_worker_opens_today_on_notification_click(): void
    {
        $script = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("addEventListener('push'", $script);
        $this->assertStringContainsString("addEventListener('notificationclick'", $script);
        $this->assertStringContainsString('/field/today', $script);
    }
}
