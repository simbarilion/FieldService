<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketStatusService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_can_upload_before_photo_on_own_ticket(): void
    {
        Storage::fake('local');
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $me->id, 'status' => TicketStatus::InProgress]);
        $file = $this->jpegUpload('before.jpg');

        $this->actingAs($me)->post('/tickets/'.$ticket->id.'/photos', [
            'kind' => 'before',
            'photo' => $file,
        ])->assertRedirect();

        $this->assertSame(1, $ticket->photos()->where('kind', 'before')->count());
    }

    public function test_cannot_upload_photo_after_close(): void
    {
        Storage::fake('local');
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $me->id, 'status' => TicketStatus::Closed]);

        $this->actingAs($me)->post('/tickets/'.$ticket->id.'/photos', [
            'kind' => 'before',
            'photo' => $this->jpegUpload('x.jpg'),
        ])->assertForbidden();
    }

    public function test_foreign_specialist_upload_rejected_as_reassigned(): void
    {
        Storage::fake('local');
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $owner->id, 'status' => TicketStatus::InProgress]);

        $this->actingAs($other)
            ->postJson('/tickets/'.$ticket->id.'/photos', [
                'kind' => 'before',
                'photo' => $this->jpegUpload('x.jpg'),
            ])
            ->assertForbidden()
            ->assertJsonFragment(['message' => 'Заявка переназначена']);
    }

    public function test_too_large_photo_has_validation_error(): void
    {
        Storage::fake('local');
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::InProgress]);
        $file = UploadedFile::fake()->create('big.jpg', 11000, 'image/jpeg');

        $this->actingAs($dispatcher)->post('/tickets/'.$ticket->id.'/photos', [
            'kind' => 'after',
            'photo' => $file,
        ])->assertSessionHasErrors('photo');
    }

    public function test_in_progress_to_awaiting_act_requires_comment(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $me->id, 'status' => TicketStatus::InProgress]);

        $this->expectException(DomainException::class);
        app(TicketStatusService::class)->transition($ticket, $me, TicketStatus::AwaitingAct);
    }

    public function test_specialist_can_save_report_and_material(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $me->id, 'status' => TicketStatus::InProgress]);

        $this->actingAs($me)->put('/tickets/'.$ticket->id.'/report', [
            'comment' => 'Почистил фильтр',
        ])->assertRedirect();

        $this->assertDatabaseHas('ticket_reports', [
            'ticket_id' => $ticket->id,
            'comment' => 'Почистил фильтр',
        ]);

        $this->actingAs($me)->post('/tickets/'.$ticket->id.'/materials', [
            'name' => 'Фильтр',
            'quantity' => '2',
            'unit' => 'pcs',
        ])->assertRedirect();

        $material = $ticket->materials()->firstOrFail();
        $this->assertSame('Фильтр', $material->name);

        $this->actingAs($me)
            ->delete('/tickets/'.$ticket->id.'/materials/'.$material->id)
            ->assertRedirect();

        $this->assertSame(0, $ticket->materials()->count());
    }

    public function test_photo_picker_shows_short_empty_label(): void
    {
        $me = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $me->id, 'status' => TicketStatus::InProgress]);

        $this->actingAs($me)
            ->get('/field/tickets/'.$ticket->id)
            ->assertOk()
            ->assertSee('Не выбран')
            ->assertDontSee('Файл не выбран');
    }

    public function test_specialist_cannot_add_material_to_foreign_ticket(): void
    {
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $owner->id, 'status' => TicketStatus::InProgress]);

        $this->actingAs($other)->post('/tickets/'.$ticket->id.'/materials', [
            'name' => 'Фильтр',
            'quantity' => '1',
            'unit' => 'pcs',
        ])->assertForbidden();
    }

    private function jpegUpload(string $name): UploadedFile
    {
        $jpeg = base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAMCAgMCAgMDAwMEAwMEBQgFBQQEBQoHBwYIDAoMDAsKCwsNDhIQDQ4RDgsLEBYQERMUFRUVDA8XGBYUGBIUFRT/wgALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/aAAgBAQABPxA='
        );

        return UploadedFile::fake()->createWithContent($name, $jpeg);
    }
}
