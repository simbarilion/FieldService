<?php

namespace Tests\Feature\Pwa;

use Tests\TestCase;

class ManifestTest extends TestCase
{
    public function test_manifest_is_public_and_standalone(): void
    {
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'FieldService',
                'display' => 'standalone',
                'start_url' => '/field/today',
            ]);
    }

    public function test_offline_page_is_public(): void
    {
        $this->get('/offline')
            ->assertOk()
            ->assertSee('Нет сети');
    }
}
