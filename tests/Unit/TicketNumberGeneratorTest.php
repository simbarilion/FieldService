<?php

namespace Tests\Unit;

use App\Models\Ticket;
use App\Services\TicketNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_number_is_1001(): void
    {
        $this->assertSame(1001, (new TicketNumberGenerator)->next());
    }

    public function test_next_number_increments_max(): void
    {
        Ticket::factory()->create(['number' => 1542]);

        $this->assertSame(1543, (new TicketNumberGenerator)->next());
    }
}
