<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'address' => 'г. Барнаул, '.fake()->streetAddress(),
            'lat' => 53.347378,
            'lng' => 83.778442,
            'notes' => null,
        ];
    }
}
