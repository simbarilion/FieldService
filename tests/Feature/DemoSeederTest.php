<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_barnaul_cast(): void
    {
        Storage::fake('local');

        $this->seed(\Database\Seeders\WorkTypeSeeder::class);
        $this->seed(\Database\Seeders\DemoSeeder::class);

        $this->assertTrue(User::query()->where('email', 'manager@fs.test')->exists());
        $this->assertSame(3, User::query()->where('role', 'specialist')->count());
        $this->assertGreaterThanOrEqual(3, Client::count());
        $this->assertGreaterThanOrEqual(10, Ticket::count());
        $this->assertTrue(Site::query()->where('address', 'like', '%Барнаул%')->exists());
    }
}
