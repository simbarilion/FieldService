<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use App\Services\TicketNumberGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        $client = Client::factory()->create();

        return [
            'number' => app(TicketNumberGenerator::class)->next(),
            'client_id' => $client->id,
            'site_id' => Site::factory()->create(['client_id' => $client->id])->id,
            'work_type_id' => WorkType::factory(),
            'description' => fake()->sentence(),
            'specialist_id' => null,
            'status' => TicketStatus::New,
            'planned_at' => now()->addDay(),
            'created_by' => User::factory()->dispatcher(),
            'closed_at' => null,
            'closed_by' => null,
        ];
    }
}
