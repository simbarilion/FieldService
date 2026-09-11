<?php

namespace Tests\Feature\Office;

use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use App\Services\SiteHistoryQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClientHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_card_shows_history_for_selected_site(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        [$client, $lenina, $popova, $ivan, $type] = $this->setupClient();
        $this->closedTicket($lenina, $ivan, $type, '2026-09-14 10:00', '2026-09-14 12:14', 10001);
        $this->closedTicket($popova, $ivan, $type, '2026-07-02 09:00', '2026-07-02 11:00', 10007);

        $this->actingAs($dispatcher)
            ->get(route('clients.edit', $client))
            ->assertOk()
            ->assertSee('История объекта')
            ->assertSee('г. Барнаул, пр. Ленина, 56')
            ->assertSee('г. Барнаул, ул. Попова, 36')
            ->assertSee('14.09.2026')
            ->assertSee('Диагностика кондиционера')
            ->assertSee('Иван Петров')
            ->assertSee('2 ч 14 мин')
            ->assertSee('Акт № 10001')
            ->assertDontSee('Акт № 10007')
            ->assertDontSee('02.07.2026');
    }

    public function test_single_site_has_no_address_dropdown(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $client = Client::factory()->create();
        $site = Site::factory()->create(['client_id' => $client->id, 'address' => 'г. Барнаул, пр. Ленина, 56']);
        $specialist = User::factory()->specialist()->create(['name' => 'Иван Петров']);
        $type = WorkType::factory()->create(['name' => 'Диагностика кондиционера']);
        $this->closedTicket($site, $specialist, $type, '2026-09-14 10:00', '2026-09-14 12:14', 10001);

        $html = $this->actingAs($dispatcher)
            ->get(route('clients.edit', $client))
            ->assertOk()
            ->assertSee('г. Барнаул, пр. Ленина, 56')
            ->assertSee('История объекта')
            ->getContent();

        $this->assertStringNotContainsString('name="site_id"', $html);
    }

    public function test_client_without_sites_has_no_history_block(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $client = Client::factory()->create();

        $this->actingAs($dispatcher)
            ->get(route('clients.edit', $client))
            ->assertOk()
            ->assertDontSee('История объекта');
    }

    public function test_switching_site_shows_that_address_history(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        [$client, $lenina, $popova, $ivan, $type] = $this->setupClient();
        $this->closedTicket($lenina, $ivan, $type, '2026-09-14 10:00', '2026-09-14 12:14', 10001);
        $this->closedTicket($popova, $ivan, $type, '2026-07-02 09:00', '2026-07-02 11:00', 10007);

        $this->actingAs($dispatcher)
            ->get(route('clients.edit', ['client' => $client, 'site_id' => $popova->id]))
            ->assertOk()
            ->assertSee('Акт № 10007')
            ->assertSee('02.07.2026')
            ->assertDontSee('Акт № 10001');
    }

    public function test_specialist_cannot_open_client_history(): void
    {
        $specialist = User::factory()->specialist()->create();
        $client = Client::factory()->create();

        $this->actingAs($specialist)
            ->get(route('clients.edit', $client))
            ->assertForbidden();
    }

    public function test_history_fragment_returns_next_page(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $client = Client::factory()->create();
        $site = Site::factory()->create(['client_id' => $client->id]);
        $specialist = User::factory()->specialist()->create(['name' => 'Иван Петров']);
        $type = WorkType::factory()->create(['name' => 'Диагностика кондиционера']);

        for ($i = 0; $i < SiteHistoryQuery::PER_PAGE + 1; $i++) {
            $day = Carbon::parse('2026-09-01')->addDays($i);
            $this->closedTicket(
                $site,
                $specialist,
                $type,
                $day->copy()->setTime(10, 0)->toDateTimeString(),
                $day->copy()->setTime(12, 0)->toDateTimeString(),
                10001 + $i,
            );
        }

        $first = $this->actingAs($dispatcher)
            ->get(route('clients.edit', $client))
            ->assertOk();
        $first->assertSee('Акт № 10021');
        $first->assertDontSee('Акт № 10001');

        $this->actingAs($dispatcher)
            ->get(route('clients.edit', ['client' => $client, 'page' => 2, 'fragment' => 1]))
            ->assertOk()
            ->assertSee('Акт № 10001')
            ->assertDontSee('История объекта');
    }

    /**
     * @return array{0: Client, 1: Site, 2: Site, 3: User, 4: WorkType}
     */
    private function setupClient(): array
    {
        $client = Client::factory()->create(['name' => 'ООО «АлтайКлимат»']);
        $lenina = Site::factory()->create(['client_id' => $client->id, 'address' => 'г. Барнаул, пр. Ленина, 56']);
        $popova = Site::factory()->create(['client_id' => $client->id, 'address' => 'г. Барнаул, ул. Попова, 36']);
        $specialist = User::factory()->specialist()->create(['name' => 'Иван Петров']);
        $type = WorkType::factory()->create(['name' => 'Диагностика кондиционера']);

        return [$client, $lenina, $popova, $specialist, $type];
    }

    private function closedTicket(
        Site $site,
        User $specialist,
        WorkType $type,
        string $arrivedAt,
        string $closedAt,
        int $number,
    ): Ticket {
        $ticket = Ticket::factory()->create([
            'client_id' => $site->client_id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'specialist_id' => $specialist->id,
            'status' => TicketStatus::Closed,
            'closed_at' => Carbon::parse($closedAt),
            'closed_by' => $specialist->id,
            'number' => $number,
        ]);

        $event = $ticket->events()->create([
            'user_id' => $specialist->id,
            'from_status' => TicketStatus::EnRoute,
            'to_status' => TicketStatus::Arrived,
        ]);
        $event->created_at = Carbon::parse($arrivedAt);
        $event->save();

        return $ticket;
    }
}
