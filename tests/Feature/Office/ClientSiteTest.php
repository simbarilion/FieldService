<?php

namespace Tests\Feature\Office;

use App\Models\Client;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\WorkTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_type_seeder_creates_five_types(): void
    {
        $this->seed(WorkTypeSeeder::class);

        $this->assertSame(5, WorkType::count());
        $this->assertTrue(WorkType::query()->where('code', 'ventilation')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'heating')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'conditioning')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'installation')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'service')->exists());
    }

    public function test_dispatcher_can_create_client_and_site(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)
            ->post('/clients', [
                'name' => 'ООО Альфа',
                'phone' => '+7 3852 00-00-00',
                'notes' => '',
            ])
            ->assertRedirect();

        $client = Client::query()->where('name', 'ООО Альфа')->firstOrFail();

        $this->actingAs($dispatcher)
            ->post("/clients/{$client->id}/sites", [
                'address' => 'г. Барнаул, пр. Ленина, 1',
                'lat' => '53.347378',
                'lng' => '83.778442',
                'notes' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sites', [
            'client_id' => $client->id,
            'address' => 'г. Барнаул, пр. Ленина, 1',
        ]);
    }

    public function test_specialist_cannot_create_client(): void
    {
        $specialist = User::factory()->specialist()->create();

        $this->actingAs($specialist)
            ->post('/clients', ['name' => 'X', 'phone' => '', 'notes' => ''])
            ->assertForbidden();
    }
}
