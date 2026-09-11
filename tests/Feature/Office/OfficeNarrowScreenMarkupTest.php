<?php

namespace Tests\Feature\Office;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeNarrowScreenMarkupTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_date_filter_shows_date_label(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)
            ->get('/tickets')
            ->assertOk()
            ->assertSee('>Дата</span>', false)
            ->assertSee('ticket-date-face', false)
            ->assertSee('ticket-date-input', false)
            ->assertSee('tickets-table', false);
    }

    public function test_client_name_is_a_link_to_the_card(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $client = Client::factory()->create(['name' => 'ООО Север']);

        $this->actingAs($dispatcher)
            ->get('/clients')
            ->assertOk()
            ->assertSee('>'.$client->name.'</a>', false)
            ->assertSee('>Объекты</th>', false)
            ->assertSee('text-right', false);
    }

    public function test_calendar_toolbar_keeps_back_date_and_forward(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $html = $this->actingAs($dispatcher)
            ->get('/calendar')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Назад', $html);
        $this->assertStringContainsString('Вперёд', $html);
        $this->assertStringContainsString('name="date"', $html);
        $this->assertStringContainsString('this.form.submit()', $html);
        $this->assertStringNotContainsString('Показать', $html);
    }

    public function test_employees_table_fits_narrow_screen(): void
    {
        $manager = User::factory()->manager()->create();
        $specialist = User::factory()->specialist()->create([
            'name' => 'Иван Полевой',
            'phone' => '+7 913 220-11-03',
        ]);

        $this->actingAs($manager)
            ->get('/users')
            ->assertOk()
            ->assertSee('tickets-table', false)
            ->assertSee('employees-table', false)
            ->assertSee('/users/'.$specialist->id.'/edit', false)
            ->assertSee('>'.$specialist->name.'</a>', false)
            ->assertSee('>Телефон</th>', false)
            ->assertSee('<th>Телефон</th>', false)
            ->assertSee('+7 913 220-11-03')
            ->assertSee('>Актив</span>', false)
            ->assertSee('>Email</th>', false);
    }

    public function test_site_form_keeps_coordinates_for_desktop(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $client = Client::factory()->create();

        $this->actingAs($dispatcher)
            ->get('/clients/'.$client->id.'/edit')
            ->assertOk()
            ->assertSee('Широта')
            ->assertSee('Долгота')
            ->assertSee('hidden md:grid', false);
    }
}
