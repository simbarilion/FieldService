<?php

namespace Tests\Unit;

use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use App\Services\SiteHistoryFilters;
use App\Services\SiteHistoryQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SiteHistoryQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_closed_tickets_of_the_site_are_listed(): void
    {
        [$site, $other, $specialist, $type] = $this->setupSites();

        $closed = $this->closedTicket($site, $specialist, $type, '2026-09-14 10:00', '2026-09-14 12:14');
        $this->closedTicket($other, $specialist, $type, '2026-09-14 11:00', '2026-09-14 13:00');
        Ticket::factory()->create([
            'client_id' => $site->client_id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'specialist_id' => $specialist->id,
            'status' => TicketStatus::AwaitingAct,
        ]);
        Ticket::factory()->create([
            'client_id' => $site->client_id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'status' => TicketStatus::Cancelled,
        ]);

        $entries = app(SiteHistoryQuery::class)->paginate($site, SiteHistoryFilters::make())->getCollection();

        $this->assertCount(1, $entries);
        $this->assertSame($closed->id, $entries->first()->ticket->id);
    }

    public function test_default_sort_is_visit_date_descending(): void
    {
        [$site, , $specialist, $type] = $this->setupSites();

        $older = $this->closedTicket($site, $specialist, $type, '2026-07-02 09:00', '2026-07-02 11:00');
        $newer = $this->closedTicket($site, $specialist, $type, '2026-09-14 10:00', '2026-09-14 12:14');

        $ids = app(SiteHistoryQuery::class)
            ->paginate($site, SiteHistoryFilters::make())
            ->getCollection()
            ->map(fn ($entry) => $entry->ticket->id)
            ->all();

        $this->assertSame([$newer->id, $older->id], $ids);
    }

    public function test_sort_ascending_puts_oldest_first(): void
    {
        [$site, , $specialist, $type] = $this->setupSites();

        $older = $this->closedTicket($site, $specialist, $type, '2026-07-02 09:00', '2026-07-02 11:00');
        $newer = $this->closedTicket($site, $specialist, $type, '2026-09-14 10:00', '2026-09-14 12:14');

        $ids = app(SiteHistoryQuery::class)
            ->paginate($site, SiteHistoryFilters::make(sort: 'asc'))
            ->getCollection()
            ->map(fn ($entry) => $entry->ticket->id)
            ->all();

        $this->assertSame([$older->id, $newer->id], $ids);
    }

    public function test_visit_date_falls_back_to_closed_at_without_arrival(): void
    {
        [$site, , $specialist, $type] = $this->setupSites();

        $ticket = Ticket::factory()->create([
            'client_id' => $site->client_id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'specialist_id' => $specialist->id,
            'status' => TicketStatus::Closed,
            'closed_at' => Carbon::parse('2026-08-01 18:00:00'),
            'closed_by' => $specialist->id,
        ]);

        $entry = app(SiteHistoryQuery::class)->paginate($site, SiteHistoryFilters::make())->getCollection()->first();

        $this->assertSame($ticket->id, $entry->ticket->id);
        $this->assertTrue($entry->visitedAt->equalTo(Carbon::parse('2026-08-01 18:00:00')));
        $this->assertNull($entry->durationMinutes);
        $this->assertNull($entry->durationLabel());
    }

    public function test_duration_is_from_arrived_to_closed(): void
    {
        [$site, , $specialist, $type] = $this->setupSites();

        $this->closedTicket($site, $specialist, $type, '2026-09-14 10:00', '2026-09-14 12:14');

        $entry = app(SiteHistoryQuery::class)->paginate($site, SiteHistoryFilters::make())->getCollection()->first();

        $this->assertSame(134, $entry->durationMinutes);
        $this->assertSame('2 ч 14 мин', $entry->durationLabel());
        $this->assertTrue($entry->visitedAt->equalTo(Carbon::parse('2026-09-14 10:00:00')));
    }

    public function test_date_and_keyword_filters_combine(): void
    {
        [$site, , $ivan, $diagnostics] = $this->setupSites();
        $sergey = User::factory()->specialist()->create(['name' => 'Сергей Иванов']);
        $service = WorkType::factory()->create(['name' => 'Плановое обслуживание']);

        $match = $this->closedTicket($site, $ivan, $diagnostics, '2026-09-14 10:00', '2026-09-14 12:00');
        $this->closedTicket($site, $sergey, $service, '2026-07-02 09:00', '2026-07-02 11:00');
        $this->closedTicket($site, $ivan, $diagnostics, '2026-06-01 09:00', '2026-06-01 10:00');

        $entries = app(SiteHistoryQuery::class)->paginate($site, SiteHistoryFilters::make(
            from: '2026-09-01',
            to: '2026-09-30',
            q: 'диагност',
        ))->getCollection();

        $this->assertCount(1, $entries);
        $this->assertSame($match->id, $entries->first()->ticket->id);
    }

    public function test_keyword_matches_specialist_and_act_number(): void
    {
        [$site, , $ivan, $type] = $this->setupSites();
        $sergey = User::factory()->specialist()->create(['name' => 'Сергей Иванов']);

        $petrov = $this->closedTicket($site, $ivan, $type, '2026-09-14 10:00', '2026-09-14 12:00', number: 10001);
        $numbered = $this->closedTicket($site, $sergey, $type, '2026-07-02 09:00', '2026-07-02 11:00', number: 10007);

        $byName = app(SiteHistoryQuery::class)
            ->paginate($site, SiteHistoryFilters::make(q: 'Петров'))
            ->getCollection();
        $byNumber = app(SiteHistoryQuery::class)
            ->paginate($site, SiteHistoryFilters::make(q: '10007'))
            ->getCollection();

        $this->assertCount(1, $byName);
        $this->assertSame($petrov->id, $byName->first()->ticket->id);
        $this->assertCount(1, $byNumber);
        $this->assertSame($numbered->id, $byNumber->first()->ticket->id);
    }

    /**
     * @return array{0: Site, 1: Site, 2: User, 3: WorkType}
     */
    private function setupSites(): array
    {
        $client = Client::factory()->create();
        $site = Site::factory()->create(['client_id' => $client->id, 'address' => 'г. Барнаул, пр. Ленина, 56']);
        $other = Site::factory()->create(['client_id' => $client->id, 'address' => 'г. Барнаул, ул. Попова, 36']);
        $specialist = User::factory()->specialist()->create(['name' => 'Иван Петров']);
        $type = WorkType::factory()->create(['name' => 'Диагностика кондиционера']);

        return [$site, $other, $specialist, $type];
    }

    private function closedTicket(
        Site $site,
        User $specialist,
        WorkType $type,
        string $arrivedAt,
        string $closedAt,
        ?int $number = null,
    ): Ticket {
        $ticket = Ticket::factory()->create([
            'client_id' => $site->client_id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'specialist_id' => $specialist->id,
            'status' => TicketStatus::Closed,
            'closed_at' => Carbon::parse($closedAt),
            'closed_by' => $specialist->id,
            ...($number !== null ? ['number' => $number] : []),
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
