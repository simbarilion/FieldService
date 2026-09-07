<?php

namespace Database\Seeders;

use App\Enums\MaterialUnit;
use App\Enums\PhotoKind;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    private const TINY_JPEG = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAMCAgMCAgMDAwMEAwMEBQgFBQQEBQoHBwYIDAoMDAsKCwsNDhIQDQ4RDgsLEBYQERMUFRUVDA8XGBYUGBIUFRT/wgALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/aAAgBAQABPxA=';

    public function run(): void
    {
        $this->call(WorkTypeSeeder::class);

        $manager = User::query()->create([
            'name' => 'Анна Волкова',
            'email' => 'manager@fs.test',
            'password' => 'password',
            'role' => UserRole::Manager,
            'phone' => '+7 3852 20-10-01',
            'is_active' => true,
        ]);

        $dispatcher = User::query()->create([
            'name' => 'Ольга Смирнова',
            'email' => 'dispatcher@fs.test',
            'password' => 'password',
            'role' => UserRole::Dispatcher,
            'phone' => '+7 3852 20-10-02',
            'is_active' => true,
        ]);

        $ivan = User::query()->create([
            'name' => 'Иван Петров',
            'email' => 'ivan@fs.test',
            'password' => 'password',
            'role' => UserRole::Specialist,
            'phone' => '+7 913 220-11-01',
            'is_active' => true,
        ]);

        $petr = User::query()->create([
            'name' => 'Пётр Сидоров',
            'email' => 'petr@fs.test',
            'password' => 'password',
            'role' => UserRole::Specialist,
            'phone' => '+7 913 220-11-02',
            'is_active' => true,
        ]);

        $sergey = User::query()->create([
            'name' => 'Сергей Козлов',
            'email' => 'sergey@fs.test',
            'password' => 'password',
            'role' => UserRole::Specialist,
            'phone' => '+7 913 220-11-03',
            'is_active' => true,
        ]);

        $types = WorkType::query()->get()->keyBy('code');

        $climate = Client::query()->create([
            'name' => 'ООО «АлтайКлимат»',
            'phone' => '+7 3852 35-40-10',
            'notes' => 'Обслуживание офисов в центре.',
        ]);
        $climateOffice = Site::query()->create([
            'client_id' => $climate->id,
            'address' => 'г. Барнаул, пр. Ленина, 56',
            'lat' => 53.347568,
            'lng' => 83.779837,
            'notes' => 'Офис на 4 этаже, пропуск на ресепшене.',
        ]);
        $climateShop = Site::query()->create([
            'client_id' => $climate->id,
            'address' => 'г. Барнаул, ул. Попова, 36',
            'lat' => 53.347890,
            'lng' => 83.776200,
            'notes' => 'Торговый зал, вход со двора.',
        ]);

        $pioneer = Client::query()->create([
            'name' => 'ТРЦ «Пионер»',
            'phone' => '+7 3852 66-20-20',
            'notes' => 'Круглосуточный доступ через охрану.',
        ]);
        $pioneerMall = Site::query()->create([
            'client_id' => $pioneer->id,
            'address' => 'г. Барнаул, Павловский тракт, 188',
            'lat' => 53.360500,
            'lng' => 83.689200,
            'notes' => 'Крыша, блок кондиционирования.',
        ]);

        $uk = Client::query()->create([
            'name' => 'УК «Центральная»',
            'phone' => '+7 3852 63-15-15',
            'notes' => 'Жилой фонд Ленинского района.',
        ]);
        $ukHouse = Site::query()->create([
            'client_id' => $uk->id,
            'address' => 'г. Барнаул, ул. Малахова, 86',
            'lat' => 53.334200,
            'lng' => 83.754800,
            'notes' => 'Подвал, ключ у консьержа.',
        ]);
        $ukSchool = Site::query()->create([
            'client_id' => $uk->id,
            'address' => 'г. Барнаул, ул. Советская, 47',
            'lat' => 53.346800,
            'lng' => 83.790100,
            'notes' => 'Школа, работы после 16:00.',
        ]);

        $todayMorning = now()->startOfDay()->addHours(9);
        $todayNoon = now()->startOfDay()->addHours(12);
        $todayAfternoon = now()->startOfDay()->addHours(15);
        $yesterday = now()->subDay()->setTime(11, 0);
        $threeDaysAgo = now()->subDays(3)->setTime(10, 0);
        $tomorrow = now()->addDay()->setTime(10, 0);
        $nextWeek = now()->addDays(5)->setTime(9, 0);

        $newTicket = $this->makeTicket([
            'number' => 1001,
            'client_id' => $climate->id,
            'site_id' => $climateOffice->id,
            'work_type_id' => $types['ventilation']->id,
            'description' => 'Шум приточного вентилятора в офисе, нужна диагностика.',
            'specialist_id' => null,
            'status' => TicketStatus::New,
            'planned_at' => $tomorrow,
            'created_by' => $dispatcher->id,
        ]);
        $this->event($newTicket, $dispatcher, TicketStatus::New, TicketStatus::New, 'Заявка создана');

        $assignedToday = $this->makeTicket([
            'number' => 1002,
            'client_id' => $pioneer->id,
            'site_id' => $pioneerMall->id,
            'work_type_id' => $types['conditioning']->id,
            'description' => 'Не холодит внутренний блок на фудкорте.',
            'specialist_id' => $ivan->id,
            'status' => TicketStatus::Assigned,
            'planned_at' => $todayMorning,
            'created_by' => $dispatcher->id,
        ]);
        $this->event($assignedToday, $dispatcher, TicketStatus::New, TicketStatus::Assigned, 'Назначен Иван Петров');

        $overdueAssigned = $this->makeTicket([
            'number' => 1003,
            'client_id' => $uk->id,
            'site_id' => $ukHouse->id,
            'work_type_id' => $types['heating']->id,
            'description' => 'Течь на узле отопления в подвале.',
            'specialist_id' => $petr->id,
            'status' => TicketStatus::Assigned,
            'planned_at' => $yesterday,
            'created_by' => $manager->id,
        ]);
        $this->event($overdueAssigned, $manager, TicketStatus::New, TicketStatus::Assigned, 'Назначен Пётр Сидоров');

        $enRoute = $this->makeTicket([
            'number' => 1004,
            'client_id' => $climate->id,
            'site_id' => $climateShop->id,
            'work_type_id' => $types['service']->id,
            'description' => 'Плановый сервис кассетного кондиционера.',
            'specialist_id' => $sergey->id,
            'status' => TicketStatus::EnRoute,
            'planned_at' => $todayNoon,
            'created_by' => $dispatcher->id,
        ]);
        $this->event($enRoute, $dispatcher, TicketStatus::New, TicketStatus::Assigned);
        $this->event($enRoute, $sergey, TicketStatus::Assigned, TicketStatus::EnRoute);

        $arrived = $this->makeTicket([
            'number' => 1005,
            'client_id' => $uk->id,
            'site_id' => $ukSchool->id,
            'work_type_id' => $types['ventilation']->id,
            'description' => 'Слабая тяга вытяжки в столовой.',
            'specialist_id' => $ivan->id,
            'status' => TicketStatus::Arrived,
            'planned_at' => $todayNoon,
            'created_by' => $dispatcher->id,
        ]);
        $this->event($arrived, $dispatcher, TicketStatus::New, TicketStatus::Assigned);
        $this->event($arrived, $ivan, TicketStatus::Assigned, TicketStatus::EnRoute);
        $this->event($arrived, $ivan, TicketStatus::EnRoute, TicketStatus::Arrived, null, 53.346800, 83.790100, 40);

        $inProgress = $this->makeTicket([
            'number' => 1006,
            'client_id' => $pioneer->id,
            'site_id' => $pioneerMall->id,
            'work_type_id' => $types['installation']->id,
            'description' => 'Монтаж внутреннего блока в магазине на 2 этаже.',
            'specialist_id' => $petr->id,
            'status' => TicketStatus::InProgress,
            'planned_at' => $todayMorning,
            'created_by' => $dispatcher->id,
        ]);
        $this->event($inProgress, $dispatcher, TicketStatus::New, TicketStatus::Assigned);
        $this->event($inProgress, $petr, TicketStatus::Assigned, TicketStatus::EnRoute);
        $this->event($inProgress, $petr, TicketStatus::EnRoute, TicketStatus::Arrived, 'без координат');
        $this->event($inProgress, $petr, TicketStatus::Arrived, TicketStatus::InProgress);
        $inProgress->materials()->create([
            'name' => 'Медная труба 1/4',
            'quantity' => '6.00',
            'unit' => MaterialUnit::M,
        ]);
        $inProgress->materials()->create([
            'name' => 'Кронштейн',
            'quantity' => '2.00',
            'unit' => MaterialUnit::Pcs,
        ]);
        $this->attachPhoto($inProgress, $petr, PhotoKind::Before);

        $awaitingAct = $this->makeTicket([
            'number' => 1007,
            'client_id' => $climate->id,
            'site_id' => $climateOffice->id,
            'work_type_id' => $types['service']->id,
            'description' => 'Чистка внутреннего блока кабинета директора.',
            'specialist_id' => $sergey->id,
            'status' => TicketStatus::AwaitingAct,
            'planned_at' => $todayAfternoon,
            'created_by' => $dispatcher->id,
        ]);
        $this->event($awaitingAct, $dispatcher, TicketStatus::New, TicketStatus::Assigned);
        $this->event($awaitingAct, $sergey, TicketStatus::InProgress, TicketStatus::AwaitingAct);
        $awaitingAct->report()->create(['comment' => 'Разобрал внутренний блок, промыл теплообменник, собрал.']);
        $this->attachPhoto($awaitingAct, $sergey, PhotoKind::Before);
        $this->attachPhoto($awaitingAct, $sergey, PhotoKind::After);

        $closed = $this->makeTicket([
            'number' => 1008,
            'client_id' => $uk->id,
            'site_id' => $ukHouse->id,
            'work_type_id' => $types['heating']->id,
            'description' => 'Замена циркуляционного насоса.',
            'specialist_id' => $ivan->id,
            'status' => TicketStatus::Closed,
            'planned_at' => $yesterday,
            'created_by' => $dispatcher->id,
            'closed_at' => $yesterday->copy()->addHours(4),
            'closed_by' => $ivan->id,
        ]);
        $this->event($closed, $dispatcher, TicketStatus::New, TicketStatus::Assigned);
        $this->event($closed, $ivan, TicketStatus::AwaitingAct, TicketStatus::Closed);
        $closed->report()->create(['comment' => 'Насос заменён, система заполнена, течи нет.']);
        $closed->materials()->create([
            'name' => 'Насос Grundfos',
            'quantity' => '1.00',
            'unit' => MaterialUnit::Pcs,
        ]);
        $this->attachPhoto($closed, $ivan, PhotoKind::Before);
        $this->attachPhoto($closed, $ivan, PhotoKind::After);
        $this->attachPhoto($closed, $ivan, PhotoKind::Act);

        $cancelled = $this->makeTicket([
            'number' => 1009,
            'client_id' => $pioneer->id,
            'site_id' => $pioneerMall->id,
            'work_type_id' => $types['conditioning']->id,
            'description' => 'Клиент отменил выезд: блок заработал сам.',
            'specialist_id' => $petr->id,
            'status' => TicketStatus::Cancelled,
            'planned_at' => $yesterday,
            'created_by' => $manager->id,
        ]);
        $this->event($cancelled, $manager, TicketStatus::Assigned, TicketStatus::Cancelled, 'Отмена по просьбе клиента');

        $this->makeTicket([
            'number' => 1010,
            'client_id' => $climate->id,
            'site_id' => $climateShop->id,
            'work_type_id' => $types['installation']->id,
            'description' => 'Монтаж приточной установки после поставки оборудования.',
            'specialist_id' => $ivan->id,
            'status' => TicketStatus::Assigned,
            'planned_at' => $nextWeek,
            'created_by' => $dispatcher->id,
        ]);

        $overdueEnRoute = $this->makeTicket([
            'number' => 1011,
            'client_id' => $uk->id,
            'site_id' => $ukSchool->id,
            'work_type_id' => $types['ventilation']->id,
            'description' => 'Аварийный ремонт вытяжки в спортзале.',
            'specialist_id' => $sergey->id,
            'status' => TicketStatus::EnRoute,
            'planned_at' => $threeDaysAgo,
            'created_by' => $manager->id,
        ]);
        $this->event($overdueEnRoute, $manager, TicketStatus::New, TicketStatus::Assigned);
        $this->event($overdueEnRoute, $sergey, TicketStatus::Assigned, TicketStatus::EnRoute);

        $this->makeTicket([
            'number' => 1012,
            'client_id' => $pioneer->id,
            'site_id' => $pioneerMall->id,
            'work_type_id' => $types['service']->id,
            'description' => 'Сезонное ТО наружных блоков на кровле.',
            'specialist_id' => $petr->id,
            'status' => TicketStatus::Assigned,
            'planned_at' => $todayAfternoon,
            'created_by' => $dispatcher->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeTicket(array $attributes): Ticket
    {
        return Ticket::query()->create($attributes);
    }

    private function event(
        Ticket $ticket,
        User $user,
        TicketStatus $from,
        TicketStatus $to,
        ?string $note = null,
        ?float $lat = null,
        ?float $lng = null,
        ?int $distanceM = null,
    ): void {
        $ticket->events()->create([
            'user_id' => $user->id,
            'from_status' => $from,
            'to_status' => $to,
            'lat' => $lat,
            'lng' => $lng,
            'distance_m' => $distanceM,
            'note' => $note,
        ]);
    }

    private function attachPhoto(Ticket $ticket, User $uploader, PhotoKind $kind): void
    {
        $path = 'tickets/'.$ticket->id.'/'.$kind->value.'/demo.jpg';
        Storage::disk('local')->put($path, (string) base64_decode(self::TINY_JPEG));

        $ticket->photos()->create([
            'kind' => $kind,
            'path' => $path,
            'uploaded_by' => $uploader->id,
        ]);
    }
}
