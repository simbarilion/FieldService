<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActScanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_office_can_upload_signed_pdf_on_closed_ticket(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = $this->closedTicket();

        $this->actingAs($dispatcher)
            ->from(route('clients.edit', $ticket->client))
            ->post(route('tickets.act-scan.store', $ticket), [
                'scan' => UploadedFile::fake()->create('act-10001.pdf', 200, 'application/pdf'),
            ])
            ->assertRedirect();

        $ticket->refresh()->load('report');
        $this->assertNotNull($ticket->report?->signed_pdf_path);
        Storage::disk('local')->assertExists($ticket->report->signed_pdf_path);
    }

    public function test_office_can_download_signed_pdf(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = $this->closedTicket();
        $path = 'tickets/'.$ticket->id.'/act-signed-'.$ticket->number.'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 signed');
        $ticket->report()->create([
            'comment' => '',
            'signed_pdf_path' => $path,
            'signed_pdf_uploaded_at' => now(),
            'signed_pdf_uploaded_by' => $dispatcher->id,
        ]);

        $response = $this->actingAs($dispatcher)
            ->get(route('tickets.act-scan', $ticket))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringContainsString('signed', $response->streamedContent());
    }

    public function test_download_without_scan_is_not_found(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = $this->closedTicket();

        $this->actingAs($dispatcher)
            ->get(route('tickets.act-scan', $ticket))
            ->assertNotFound();
    }

    public function test_specialist_cannot_upload_signed_pdf(): void
    {
        $ticket = $this->closedTicket();
        $specialist = User::find($ticket->specialist_id);

        $this->actingAs($specialist)
            ->post(route('tickets.act-scan.store', $ticket), [
                'scan' => UploadedFile::fake()->create('act.pdf', 200, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_generating_print_pdf_keeps_signed_scan(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = $this->closedTicket();
        $path = 'tickets/'.$ticket->id.'/act-signed-'.$ticket->number.'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 signed');
        $ticket->report()->create([
            'comment' => '',
            'signed_pdf_path' => $path,
            'signed_pdf_uploaded_at' => now(),
            'signed_pdf_uploaded_by' => $dispatcher->id,
        ]);

        $this->actingAs($dispatcher)->get('/tickets/'.$ticket->id.'/act.pdf')->assertOk();

        $this->assertSame($path, $ticket->fresh()->report->signed_pdf_path);
    }

    public function test_history_row_links_to_scan_when_uploaded(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = $this->closedTicket();
        $path = 'tickets/'.$ticket->id.'/act-signed-'.$ticket->number.'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 signed');
        $ticket->report()->create([
            'comment' => '',
            'signed_pdf_path' => $path,
        ]);

        $html = $this->actingAs($dispatcher)
            ->get(route('clients.edit', $ticket->client))
            ->assertOk()
            ->assertSee('✓ Акт № '.$ticket->number)
            ->assertSee(route('tickets.act-scan', $ticket), false)
            ->getContent();

        $this->assertStringContainsString('Заменить', $html);
        $this->assertStringContainsString('for="act-scan-'.$ticket->id.'"', $html);
    }

    public function test_history_row_offers_upload_when_scan_missing(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = $this->closedTicket();

        $this->actingAs($dispatcher)
            ->get(route('clients.edit', $ticket->client))
            ->assertOk()
            ->assertSee('Акт № '.$ticket->number)
            ->assertSee('Загрузить PDF')
            ->assertDontSee('✓ Акт №')
            ->assertSee('for="act-scan-'.$ticket->id.'"', false)
            ->assertSee('id="act-scan-'.$ticket->id.'"', false)
            ->assertSee('type="file"', false)
            ->assertSee('column-gap:', false);
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = $this->closedTicket();

        $this->actingAs($dispatcher)
            ->from(route('clients.edit', $ticket->client))
            ->post(route('tickets.act-scan.store', $ticket), [
                'scan' => UploadedFile::fake()->create('act.jpg', 200, 'image/jpeg'),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('scan');
    }

    private function closedTicket(): Ticket
    {
        $client = Client::factory()->create();
        $site = Site::factory()->create(['client_id' => $client->id]);
        $specialist = User::factory()->specialist()->create(['name' => 'Иван Петров']);
        $type = WorkType::factory()->create(['name' => 'Диагностика кондиционера']);

        $ticket = Ticket::factory()->create([
            'client_id' => $client->id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'specialist_id' => $specialist->id,
            'status' => TicketStatus::Closed,
            'closed_at' => Carbon::parse('2026-09-14 12:14:00'),
            'closed_by' => $specialist->id,
            'number' => 10001,
        ]);

        $event = $ticket->events()->create([
            'user_id' => $specialist->id,
            'from_status' => TicketStatus::EnRoute,
            'to_status' => TicketStatus::Arrived,
        ]);
        $event->created_at = Carbon::parse('2026-09-14 10:00:00');
        $event->save();

        return $ticket;
    }
}
