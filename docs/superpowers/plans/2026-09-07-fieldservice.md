# FieldService Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Собрать Laravel-приложение FieldService: заявка → назначение → выезд → фотоотчёт → печатный акт → фото подписанного акта → закрытие, с ролями, дашбордом, PWA специалиста и выкладкой на виртуальный хостинг Timeweb.

**Architecture:** Один Laravel 12 монолит, Blade + сессии, без JSON API и Redis. Офис (руководитель/диспетчер) и поле (специалист) — разные наборы маршрутов и шаблонов одного сайта. Домен заявок сосредоточен в enum-статусах, `TicketStatusService` и политиках; файлы лежат в `storage`, PDF акта собирает DomPDF.

**Tech Stack:** PHP 8.2+, Laravel 12, MySQL, Laravel Breeze (Blade), Pest или PHPUnit Feature-тесты, `barryvdh/laravel-dompdf`, Tailwind из Breeze, PWA (`manifest.json` + service worker), IndexedDB для очереди фото.

## Global Constraints

- PHP 8.2+, Laravel 12, MySQL; корень сайта на Timeweb — `public`; HTTPS в проде обязателен.
- Вход: email + пароль, серверная сессия; отдельного API нет; Redis и очереди-демоны нет; cron: `php artisan schedule:run`.
- Роли: `manager`, `dispatcher`, `specialist`. UI на русском.
- Статусы заявки: `new`, `assigned`, `en_route`, `arrived`, `in_progress`, `awaiting_act`, `closed`, `cancelled`.
- Номер заявки: уникальное целое с 1001, на экране «Заявка №1542».
- Просрочка считается как `planned_at < now()` при статусе не `closed` и не `cancelled` (не отдельный статус).
- Закрытие только при наличии фото `before`, фото `after`, комментария отчёта и фото акта (`act`). PDF акта заявку не закрывает. Электронной подписи на экране нет.
- Карты: Яндекс. Название компании в акте — `config('fieldservice.company_name')`.
- Не делать: Telegram, WhatsApp, 1С, SMS, кабинет клиента, GPS-трек, офлайн-статусы, склад, оплату.

## File Structure

```
app/Enums/UserRole.php
app/Enums/TicketStatus.php
app/Enums/PhotoKind.php
app/Enums/MaterialUnit.php
app/Enums/SpecialistPresence.php
app/Models/User.php
app/Models/Client.php
app/Models/Site.php
app/Models/WorkType.php
app/Models/Ticket.php
app/Models/TicketEvent.php
app/Models/TicketPhoto.php
app/Models/TicketMaterial.php
app/Models/TicketReport.php
app/Services/TicketNumberGenerator.php
app/Services/TicketStatusService.php
app/Services/GeoDistance.php
app/Services/SpecialistPresenceResolver.php
app/Services/DashboardMetrics.php
app/Services/ActPdfGenerator.php
app/Policies/TicketPolicy.php
app/Policies/UserPolicy.php
app/Policies/ClientPolicy.php
app/Http/Controllers/Auth redirect (Breeze Fortify/Breeze LoginResponse)
app/Http/Controllers/Office/DashboardController.php
app/Http/Controllers/Office/TicketController.php
app/Http/Controllers/Office/TicketAssignmentController.php
app/Http/Controllers/Office/TicketTransitionController.php
app/Http/Controllers/Office/CalendarController.php
app/Http/Controllers/Office/ClientController.php
app/Http/Controllers/Office/SiteController.php
app/Http/Controllers/Office/UserController.php
app/Http/Controllers/Field/TodayController.php
app/Http/Controllers/Field/TicketController.php
app/Http/Controllers/Field/TicketTransitionController.php
app/Http/Controllers/Shared/TicketPhotoController.php
app/Http/Controllers/Shared/TicketReportController.php
app/Http/Controllers/Shared/TicketActController.php
app/Http/Middleware/EnsureUserIsActive.php
app/Http/Middleware/EnsureRole.php
config/fieldservice.php
database/migrations/* (users columns + domain tables)
database/factories/*
database/seeders/WorkTypeSeeder.php
database/seeders/DemoSeeder.php
resources/views/layouts/office.blade.php
resources/views/layouts/field.blade.php
resources/views/office/**
resources/views/field/**
resources/views/acts/ticket.blade.php
resources/js/field-status.js
resources/js/photo-queue.js
public/manifest.webmanifest
public/sw.js
public/icons/icon-192.png
public/icons/icon-512.png
routes/web.php
tests/Feature/** 
docs/timeweb-deploy.md
```

Каждый файл — одна ответственность: enum/модель/сервис/контроллер экрана. Общая логика статусов не дублируется в контроллерах.

---

### Task 1: Каркас Laravel, роли, вход и редирект

**Files:**
- Create: Laravel 12 в корне репозитория (сохранить `docs/`)
- Create: `app/Enums/UserRole.php`
- Create: `app/Http/Middleware/EnsureUserIsActive.php`
- Create: `app/Http/Middleware/EnsureRole.php`
- Create: `config/fieldservice.php`
- Create: `tests/Feature/Auth/RoleRedirectTest.php`
- Modify: `app/Models/User.php`
- Modify: `database/migrations/*_create_users_table.php` или отдельная миграция `*_add_role_to_users_table.php`
- Modify: `database/factories/UserFactory.php`
- Modify: Breeze `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (или `LoginRequest` / `RedirectIfAuthenticated`) — редирект после входа
- Modify: `bootstrap/app.php` — алиасы middleware
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: ничего (старт проекта)
- Produces: `UserRole` enum (`manager` / `dispatcher` / `specialist`); `User` с полями `role: UserRole`, `phone: ?string`, `is_active: bool`; `User::factory()->manager()`, `->dispatcher()`, `->specialist()`; middleware `active`, `role:manager,dispatcher`; после входа специалист → `/field/today`, остальные → `/dashboard`

- [x] **Step 1: Создать Laravel 12 и Breeze, не удаляя `docs/`**

В корне `FieldService` (где уже лежит `docs/`):

```bash
composer create-project laravel/laravel laravel-tmp "^12.0"
```

Перенести содержимое `laravel-tmp` в корень, не затирая `docs/`. Удалить `laravel-tmp`. Затем:

```bash
composer require laravel/breeze --dev
php artisan breeze:install blade --no-interaction
npm install
npm run build
cp .env.example .env
php artisan key:generate
```

В `.env` выставить `DB_CONNECTION=mysql` и локальные креды. Создать пустую БД `fieldservice`.

- [x] **Step 2: Write the failing test**

`tests/Feature/Auth/RoleRedirectTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_is_redirected_to_today_after_login(): void
    {
        $user = User::factory()->specialist()->create([
            'email' => 'ivan@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'ivan@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/field/today');
        $this->assertAuthenticatedAs($user);
    }

    public function test_dispatcher_is_redirected_to_dashboard_after_login(): void
    {
        User::factory()->dispatcher()->create([
            'email' => 'disp@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->post('/login', [
            'email' => 'disp@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->dispatcher()->create([
            'email' => 'off@example.com',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'off@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }
}
```

- [x] **Step 3: Run test to verify it fails**

```bash
php artisan test --filter=RoleRedirectTest
```

Expected: FAIL — нет `UserRole`, нет `specialist()` у фабрики, `/field/today` и поля `role` отсутствуют.

- [x] **Step 4: Write minimal implementation**

`app/Enums/UserRole.php`:

```php
<?php

namespace App\Enums;

enum UserRole: string
{
    case Manager = 'manager';
    case Dispatcher = 'dispatcher';
    case Specialist = 'specialist';

    public function isOffice(): bool
    {
        return $this === self::Manager || $this === self::Dispatcher;
    }
}
```

`config/fieldservice.php`:

```php
<?php

return [
    'company_name' => env('COMPANY_NAME', 'FieldService'),
];
```

Миграция `database/migrations/2026_09_07_000001_add_role_fields_to_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('dispatcher');
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
    }
};
```

В `User`: `role` cast в `UserRole`, fillable `name,email,password,role,phone,is_active`. В `UserFactory` states `manager()`, `dispatcher()`, `specialist()`.

После логина (переопределить `authenticated` редирект Breeze): если `role === Specialist` → `/field/today`, иначе `/dashboard`.

В проверке логина отклонять `is_active === false` с ошибкой «Учётная запись отключена».

Временно в `routes/web.php`:

```php
Route::get('/dashboard', fn () => 'dashboard')
    ->middleware(['auth', 'active', 'role:manager,dispatcher'])
    ->name('dashboard');

Route::get('/field/today', fn () => 'today')
    ->middleware(['auth', 'active', 'role:specialist'])
    ->name('field.today');
```

Middleware `EnsureRole`: пользователь должен иметь одну из ролей из параметра. `EnsureUserIsActive`: если `!is_active` — logout и 403/редирект на логин.

- [ ] **Step 5: Run tests and commit** (тесты прогнаны; коммит не делался — ждать явной просьбы)

```bash
php artisan test --filter=RoleRedirectTest
```

Expected: PASS.

```bash
git add app/Enums/UserRole.php app/Models/User.php app/Http/Middleware database/migrations database/factories config/fieldservice.php routes/web.php tests/Feature/Auth bootstrap/app.php
git commit -m "feat: add role-based login redirects"
```

---

### Task 2: Справочники — типы работ, клиенты, объекты

**Files:**
- Create: `app/Models/WorkType.php`, `Client.php`, `Site.php`
- Create: `app/Policies/ClientPolicy.php`
- Create: `app/Http/Controllers/Office/ClientController.php`
- Create: `app/Http/Controllers/Office/SiteController.php`
- Create: `database/migrations/2026_09_07_000002_create_work_types_table.php`
- Create: `database/migrations/2026_09_07_000003_create_clients_table.php`
- Create: `database/migrations/2026_09_07_000004_create_sites_table.php`
- Create: `database/seeders/WorkTypeSeeder.php`
- Create: `database/factories/ClientFactory.php`, `SiteFactory.php`, `WorkTypeFactory.php`
- Create: `resources/views/office/clients/index.blade.php`, `create.blade.php`, `edit.blade.php`
- Create: `resources/views/office/sites/create.blade.php`, `edit.blade.php`
- Create: `tests/Feature/Office/ClientSiteTest.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `UserRole`, office middleware, `User` factories
- Produces: `WorkType` (`code: string`, `name: string`) с кодами `ventilation`, `heating`, `conditioning`, `installation`, `service`; `Client` (`name`, `phone`, `notes`); `Site` (`client_id`, `address`, `lat`, `lng`, `notes`); CRUD клиентов/объектов только для `manager` и `dispatcher`; сидер типов работ

- [x] **Step 1: Write the failing test**

`tests/Feature/Office/ClientSiteTest.php`:

```php
<?php

namespace Tests\Feature\Office;

use App\Models\Client;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\WorkTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_type_seeder_creates_five_types(): void
    {
        $this->seed(WorkTypeSeeder::class);

        $this->assertSame(5, WorkType::count());
        $this->assertTrue(WorkType::query()->where('code', 'ventilation')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'heating')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'conditioning')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'installation')->exists());
        $this->assertTrue(WorkType::query()->where('code', 'service')->exists());
    }

    public function test_dispatcher_can_create_client_and_site(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $this->actingAs($dispatcher)
            ->post('/clients', [
                'name' => 'ООО Альфа',
                'phone' => '+7 3852 00-00-00',
                'notes' => '',
            ])
            ->assertRedirect();

        $client = Client::query()->where('name', 'ООО Альфа')->firstOrFail();

        $this->actingAs($dispatcher)
            ->post("/clients/{$client->id}/sites", [
                'address' => 'г. Барнаул, пр. Ленина, 1',
                'lat' => '53.347378',
                'lng' => '83.778442',
                'notes' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sites', [
            'client_id' => $client->id,
            'address' => 'г. Барнаул, пр. Ленина, 1',
        ]);
    }

    public function test_specialist_cannot_create_client(): void
    {
        $specialist = User::factory()->specialist()->create();

        $this->actingAs($specialist)
            ->post('/clients', ['name' => 'X', 'phone' => '', 'notes' => ''])
            ->assertForbidden();
    }
}
```

- [x] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=ClientSiteTest
```

Expected: FAIL — нет моделей, маршрутов, сидера.

- [x] **Step 3: Write minimal implementation**

Таблицы:

- `work_types`: `id`, `code` unique, `name`, timestamps
- `clients`: `id`, `name`, `phone` nullable, `notes` nullable, timestamps
- `sites`: `id`, `client_id` FK cascade, `address`, `lat` decimal 10,7 nullable, `lng` decimal 10,7 nullable, `notes` nullable, timestamps

`WorkTypeSeeder`:

```php
WorkType::query()->updateOrCreate(['code' => 'ventilation'], ['name' => 'Вентиляция']);
WorkType::query()->updateOrCreate(['code' => 'heating'], ['name' => 'Отопление']);
WorkType::query()->updateOrCreate(['code' => 'conditioning'], ['name' => 'Кондиционирование']);
WorkType::query()->updateOrCreate(['code' => 'installation'], ['name' => 'Монтаж']);
WorkType::query()->updateOrCreate(['code' => 'service'], ['name' => 'Сервисное обслуживание']);
```

`ClientPolicy`: `viewAny/create/update` — `$user->role->isOffice()`.

Маршруты под `auth,active,role:manager,dispatcher`:

- `GET/POST /clients`, `GET/PUT /clients/{client}`
- `POST /clients/{client}/sites`, `PUT /sites/{site}`

Простые Blade-формы: название, телефон, комментарий; у объекта — адрес, lat, lng.

- [x] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=ClientSiteTest
```

Expected: PASS.

- [ ] **Step 5: Commit** (тесты прогнаны; коммит не делался — ждать явной просьбы)

```bash
git add app/Models/WorkType.php app/Models/Client.php app/Models/Site.php app/Policies app/Http/Controllers/Office/ClientController.php app/Http/Controllers/Office/SiteController.php database resources/views/office/clients resources/views/office/sites routes/web.php tests/Feature/Office/ClientSiteTest.php
git commit -m "feat: add clients, sites, and work types"
```

---

### Task 3: Модель заявки, номер с 1001, просрочка

**Files:**
- Create: `app/Enums/TicketStatus.php`
- Create: `app/Models/Ticket.php`
- Create: `app/Services/TicketNumberGenerator.php`
- Create: `database/migrations/2026_09_07_000005_create_tickets_table.php`
- Create: `database/factories/TicketFactory.php`
- Create: `tests/Unit/TicketNumberGeneratorTest.php`
- Create: `tests/Unit/TicketOverdueTest.php`

**Interfaces:**
- Consumes: `Client`, `Site`, `WorkType`, `User`
- Produces: `TicketStatus` enum; `Ticket` (`number: int`, `client_id`, `site_id`, `work_type_id`, `description`, `specialist_id` nullable, `status: TicketStatus`, `planned_at`, `created_by`, `closed_at` nullable, `closed_by` nullable); `TicketNumberGenerator::next(): int` — max(number)+1, если пусто то `1001`; `Ticket::isOverdue(?Carbon $now = null): bool`; `Ticket::STATUS_IN_PROGRESS_FOR_DASHBOARD` не здесь — только `isOverdue`

- [x] **Step 1: Write the failing test**

`tests/Unit/TicketNumberGeneratorTest.php`:

```php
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
```

`tests/Unit/TicketOverdueTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TicketOverdueTest extends TestCase
{
    use RefreshDatabase;

    public function test_past_planned_open_ticket_is_overdue(): void
    {
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => Carbon::parse('2026-09-07 10:00:00'),
        ]);

        $this->assertTrue($ticket->isOverdue(Carbon::parse('2026-09-07 10:01:00')));
    }

    public function test_closed_ticket_is_not_overdue(): void
    {
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Closed,
            'planned_at' => Carbon::parse('2026-09-07 10:00:00'),
        ]);

        $this->assertFalse($ticket->isOverdue(Carbon::parse('2026-09-07 12:00:00')));
    }

    public function test_cancelled_ticket_is_not_overdue(): void
    {
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Cancelled,
            'planned_at' => Carbon::parse('2026-09-07 10:00:00'),
        ]);

        $this->assertFalse($ticket->isOverdue(Carbon::parse('2026-09-07 12:00:00')));
    }
}
```

- [x] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=TicketNumberGeneratorTest
php artisan test --filter=TicketOverdueTest
```

Expected: FAIL — нет enum/модели/сервиса.

- [x] **Step 3: Write minimal implementation**

`TicketStatus`:

```php
enum TicketStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case EnRoute = 'en_route';
    case Arrived = 'arrived';
    case InProgress = 'in_progress';
    case AwaitingAct = 'awaiting_act';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return $this === self::Closed || $this === self::Cancelled;
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'Новая',
            self::Assigned => 'Назначена',
            self::EnRoute => 'Выехал',
            self::Arrived => 'Прибыл',
            self::InProgress => 'В работе',
            self::AwaitingAct => 'Ожидает акт',
            self::Closed => 'Закрыта',
            self::Cancelled => 'Отменена',
        };
    }
}
```

Миграция `tickets`: unique `number`, FKs на clients/sites/work_types/users (`specialist_id` nullable, `created_by`, `closed_by` nullable), `status` string default `new`, `description` text, `planned_at` datetime, `closed_at` nullable.

`Ticket::isOverdue`:

```php
public function isOverdue(?\Illuminate\Support\Carbon $now = null): bool
{
    $now ??= now();

    return $this->planned_at->lt($now) && ! $this->status->isTerminal();
}
```

`TicketNumberGenerator::next()`:

```php
public function next(): int
{
    $max = (int) Ticket::query()->max('number');

    return $max > 0 ? $max + 1 : 1001;
}
```

Фабрика заявки: создаёт client, site, workType, created_by dispatcher, status New, planned_at завтра, number через generator или явное значение.

- [x] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=TicketNumberGeneratorTest
php artisan test --filter=TicketOverdueTest
```

Expected: PASS.

- [ ] **Step 5: Commit** (тесты прогнаны; коммит не делался — ждать явной просьбы)

```bash
git add app/Enums/TicketStatus.php app/Models/Ticket.php app/Services/TicketNumberGenerator.php database/migrations/2026_09_07_000005_create_tickets_table.php database/factories/TicketFactory.php tests/Unit/TicketNumberGeneratorTest.php tests/Unit/TicketOverdueTest.php
git commit -m "feat: add tickets with sequential numbers and overdue flag"
```

---

### Task 4: Журнал и переходы статусов

**Files:**
- Create: `app/Models/TicketEvent.php`
- Create: `app/Services/GeoDistance.php`
- Create: `app/Services/TicketStatusService.php`
- Create: `database/migrations/2026_09_07_000006_create_ticket_events_table.php`
- Create: `tests/Unit/GeoDistanceTest.php`
- Create: `tests/Feature/Tickets/TicketStatusServiceTest.php`

**Interfaces:**
- Consumes: `Ticket`, `TicketStatus`, `User`, `UserRole`
- Produces:
  - `GeoDistance::meters(float $lat1, float $lng1, float $lat2, float $lng2): int`
  - `TicketStatusService::transition(Ticket $ticket, User $actor, TicketStatus $to, ?float $lat = null, ?float $lng = null): void`
  - Если `$ticket->status === $to` — no-op, новое событие не пишется
  - Событие: `ticket_id`, `user_id`, `from_status`, `to_status`, `lat`, `lng`, `distance_m`, `note`
  - При прибытии: если есть lat/lng и у site есть координаты — `distance_m = GeoDistance::meters(...)`; иначе lat/lng/distance null (пометка «без координат» на UI по `lat === null` у события arrived)
  - Исключение `DomainException` с русским текстом, если переход запрещён

Правила `canTransition`:

Специалист (только если `$ticket->specialist_id === $actor->id` и заявка не terminal):

- `assigned → en_route`
- `en_route → arrived`
- `arrived → in_progress`
- `in_progress → awaiting_act`
- `awaiting_act → closed` (закрытие с проверкой комплекта — в Task 11; здесь специалист **ещё не** закрывает через этот метод, если нет комплекта; до Task 11 закрытие из сервиса разрешать только офису **или** оставить `closed` только через `close()` в Task 11)

Чтобы не сломать границы задач: в Task 4 **не** реализуем переход в `closed`. `closed` появится в Task 11 методом `TicketStatusService::close()`. В Task 4 офис может: назначить, ручные статусы `en_route|arrived|in_progress|awaiting_act`, отмена.

Офис (`role->isOffice()`):

- `assign(Ticket, User $actor, User $specialist): void` — specialist только с ролью specialist и `is_active`; ставит `specialist_id`, статус `assigned` (даже при переназначении из `en_route|arrived|in_progress`); из `awaiting_act` переназначение **сохраняет** `awaiting_act` и меняет только `specialist_id`; из `new` → `assigned`; запрещено для `closed|cancelled`
- `cancel(Ticket, User $actor): void` — в `cancelled`, не из `closed`
- ручной `transition` вперёд по цепочке `new/assigned/en_route/arrived/in_progress/awaiting_act` без отката назад; не в `closed`

Цепочка порядка для «вперёд»:

```php
['new', 'assigned', 'en_route', 'arrived', 'in_progress', 'awaiting_act']
```

- [x] **Step 1: Write the failing test**

`tests/Unit/GeoDistanceTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Services\GeoDistance;
use Tests\TestCase;

class GeoDistanceTest extends TestCase
{
    public function test_same_point_is_zero_meters(): void
    {
        $this->assertSame(0, (new GeoDistance)->meters(53.35, 83.78, 53.35, 83.78));
    }

    public function test_known_points_are_about_one_kilometer(): void
    {
        $meters = (new GeoDistance)->meters(53.3474, 83.7784, 53.3564, 83.7784);
        $this->assertGreaterThan(900, $meters);
        $this->assertLessThan(1100, $meters);
    }
}
```

`tests/Feature/Tickets/TicketStatusServiceTest.php` (ключевые случаи):

```php
<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketStatusService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatcher_assigns_specialist_and_writes_event(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::New, 'specialist_id' => null]);

        app(TicketStatusService::class)->assign($ticket, $dispatcher, $specialist);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Assigned, $ticket->status);
        $this->assertTrue($ticket->specialist_id === $specialist->id);
        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'to_status' => TicketStatus::Assigned->value,
        ]);
    }

    public function test_specialist_can_mark_en_route_on_own_ticket(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'specialist_id' => $specialist->id,
        ]);

        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::EnRoute);

        $this->assertSame(TicketStatus::EnRoute, $ticket->fresh()->status);
    }

    public function test_specialist_cannot_transition_foreign_ticket(): void
    {
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'specialist_id' => $owner->id,
        ]);

        $this->expectException(DomainException::class);
        app(TicketStatusService::class)->transition($ticket, $other, TicketStatus::EnRoute);
    }

    public function test_specialist_cannot_skip_or_go_back(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'specialist_id' => $specialist->id,
        ]);

        $this->expectException(DomainException::class);
        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::Arrived);
    }

    public function test_duplicate_transition_is_ignored(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $specialist->id,
        ]);

        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::EnRoute);

        $this->assertSame(TicketStatus::EnRoute, $ticket->fresh()->status);
        $this->assertSame(0, $ticket->events()->count());
    }

    public function test_arrival_stores_distance_when_coordinates_present(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $specialist->id,
        ]);
        $ticket->site->update(['lat' => 53.3474, 'lng' => 83.7784]);

        app(TicketStatusService::class)->transition(
            $ticket,
            $specialist,
            TicketStatus::Arrived,
            53.3474,
            83.7784,
        );

        $event = $ticket->events()->where('to_status', TicketStatus::Arrived->value)->firstOrFail();
        $this->assertNotNull($event->lat);
        $this->assertSame(0, $event->distance_m);
    }

    public function test_arrival_without_gps_still_succeeds(): void
    {
        $specialist = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $specialist->id,
        ]);

        app(TicketStatusService::class)->transition($ticket, $specialist, TicketStatus::Arrived);

        $event = $ticket->events()->where('to_status', TicketStatus::Arrived->value)->firstOrFail();
        $this->assertNull($event->lat);
        $this->assertNull($event->distance_m);
        $this->assertSame(TicketStatus::Arrived, $ticket->fresh()->status);
    }

    public function test_reassign_from_en_route_resets_to_assigned(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $first = User::factory()->specialist()->create();
        $second = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'specialist_id' => $first->id,
        ]);

        app(TicketStatusService::class)->assign($ticket, $dispatcher, $second);

        $ticket->refresh();
        $this->assertSame($second->id, $ticket->specialist_id);
        $this->assertSame(TicketStatus::Assigned, $ticket->status);
    }

    public function test_reassign_from_awaiting_act_keeps_status(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $first = User::factory()->specialist()->create();
        $second = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::AwaitingAct,
            'specialist_id' => $first->id,
        ]);

        app(TicketStatusService::class)->assign($ticket, $dispatcher, $second);

        $this->assertSame(TicketStatus::AwaitingAct, $ticket->fresh()->status);
        $this->assertSame($second->id, $ticket->fresh()->specialist_id);
    }
}
```

- [x] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=TicketStatusServiceTest
php artisan test --filter=GeoDistanceTest
```

Expected: FAIL — нет сервиса и таблицы событий.

- [x] **Step 3: Write minimal implementation**

`ticket_events`: `ticket_id`, `user_id`, `from_status`, `to_status`, `lat` nullable, `lng` nullable, `distance_m` unsigned int nullable, `note` nullable, timestamps.

`GeoDistance`: формула гаверсинуса, радиус 6371000 м, результат `(int) round(...)`.

`TicketStatusService`: методы `assign`, `cancel`, `transition` как в Interfaces. Писать `TicketEvent` только если статус реально меняется (кроме assign, который всегда пишет событие с note «Назначен {name}» даже если статус остался `awaiting_act` — тогда `from_status === to_status`, но note фиксирует смену специалиста; это нужно журналу). Для assign всегда создавать событие.

- [x] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=TicketStatusServiceTest
php artisan test --filter=GeoDistanceTest
```

Expected: PASS.

- [ ] **Step 5: Commit** (тесты прогнаны; коммит не делался — ждать явной просьбы)

```bash
git add app/Models/TicketEvent.php app/Services/GeoDistance.php app/Services/TicketStatusService.php database/migrations/2026_09_07_000006_create_ticket_events_table.php tests/Unit/GeoDistanceTest.php tests/Feature/Tickets/TicketStatusServiceTest.php
git commit -m "feat: add ticket status transitions and event log"
```

---

### Task 5: Политики, офисное создание заявок, список и карточка

**Files:**
- Create: `app/Policies/TicketPolicy.php`
- Create: `app/Http/Controllers/Office/TicketController.php`
- Create: `app/Http/Controllers/Office/TicketAssignmentController.php`
- Create: `app/Http/Controllers/Office/TicketTransitionController.php`
- Create: `resources/views/layouts/office.blade.php`
- Create: `resources/views/office/tickets/index.blade.php`
- Create: `resources/views/office/tickets/create.blade.php`
- Create: `resources/views/office/tickets/show.blade.php`
- Create: `tests/Feature/Office/TicketCrudTest.php`
- Modify: `app/Models/Ticket.php` — `booted` creating: number через generator, если не задан
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `TicketStatusService::assign/cancel/transition`, `TicketNumberGenerator`, `Ticket::isOverdue()`
- Produces: HTTP офиса:
  - `GET /tickets` фильтры query: `status`, `specialist_id`, `date` (Y-m-d по `planned_at`), `overdue=1`
  - `POST /tickets` поля: `client_id`, `site_id` (должен принадлежать клиенту), `work_type_id`, `description`, `planned_at`
  - `PUT /tickets/{ticket}` описание и `planned_at` только если статус `new` или `assigned` (до `en_route`)
  - `POST /tickets/{ticket}/assign` `specialist_id`; если у специалиста уже есть незакрытая заявка с `planned_at` на ту же дату — flash `warning` «У специалиста уже есть незакрытая заявка на этот день», назначение всё равно выполняется
  - `POST /tickets/{ticket}/cancel`
  - `POST /tickets/{ticket}/transition` `status`
  - `TicketPolicy::view` — office любой; specialist только свою
  - `TicketPolicy::update/assign/cancel/transition` — только office
  - Специалист на `/tickets` получает 403

- [x] **Step 1: Write the failing test**

`tests/Feature/Office/TicketCrudTest.php`:

```php
<?php

namespace Tests\Feature\Office;

use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WorkType;
use Database\Seeders\WorkTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatcher_creates_ticket_with_number_from_1001(): void
    {
        $this->seed(WorkTypeSeeder::class);
        $dispatcher = User::factory()->dispatcher()->create();
        $client = Client::factory()->create();
        $site = Site::factory()->create(['client_id' => $client->id]);
        $type = WorkType::query()->where('code', 'conditioning')->firstOrFail();

        $this->actingAs($dispatcher)->post('/tickets', [
            'client_id' => $client->id,
            'site_id' => $site->id,
            'work_type_id' => $type->id,
            'description' => 'Диагностика кондиционера',
            'planned_at' => '2026-09-14 09:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'number' => 1001,
            'description' => 'Диагностика кондиционера',
            'status' => TicketStatus::New->value,
            'created_by' => $dispatcher->id,
        ]);
    }

    public function test_specialist_cannot_list_office_tickets(): void
    {
        $specialist = User::factory()->specialist()->create();
        $this->actingAs($specialist)->get('/tickets')->assertForbidden();
    }

    public function test_specialist_cannot_view_foreign_ticket(): void
    {
        $owner = User::factory()->specialist()->create();
        $other = User::factory()->specialist()->create();
        $ticket = Ticket::factory()->create(['specialist_id' => $owner->id]);

        $this->actingAs($other)->get('/tickets/'.$ticket->id)->assertForbidden();
    }

    public function test_overdue_filter_returns_only_overdue(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => now()->subHour(),
            'number' => 1001,
        ]);
        Ticket::factory()->create([
            'status' => TicketStatus::Assigned,
            'planned_at' => now()->addHour(),
            'number' => 1002,
        ]);

        $this->actingAs($dispatcher)
            ->get('/tickets?overdue=1')
            ->assertOk()
            ->assertSee('1001')
            ->assertDontSee('1002');
    }

    public function test_cannot_edit_plan_after_en_route(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $ticket = Ticket::factory()->create([
            'status' => TicketStatus::EnRoute,
            'description' => 'Старое',
        ]);

        $this->actingAs($dispatcher)
            ->put('/tickets/'.$ticket->id, [
                'description' => 'Новое',
                'planned_at' => now()->addDay()->format('Y-m-d H:i'),
            ])
            ->assertForbidden();
    }
}
```

- [x] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=TicketCrudTest
```

Expected: FAIL — нет контроллеров/маршрутов.

- [x] **Step 3: Write minimal implementation**

`TicketPolicy` зарегистрировать в `AppServiceProvider`. Карточка show: номер «Заявка №{number}», статус, метка «Просрочена» если `isOverdue()`, клиент, адрес, тип, описание, специалист, план, пустой блок журнала (`$ticket->events` newest first). Список — таблица с фильтрами. Назначение — select специалистов `User::query()->where('role', specialist)->where('is_active', true)`. Кнопки отмены и ручного статуса для офиса.

При assign: проверить других tickets этого specialist за `planned_at->toDateString()` со статусом не terminal — session warning.

- [x] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=TicketCrudTest
```

Expected: PASS.

- [ ] **Step 5: Commit** (тесты прогнаны; коммит не делался — ждать явной просьбы)

```bash
git add app/Policies/TicketPolicy.php app/Http/Controllers/Office/TicketController.php app/Http/Controllers/Office/TicketAssignmentController.php app/Http/Controllers/Office/TicketTransitionController.php resources/views/layouts/office.blade.php resources/views/office/tickets routes/web.php tests/Feature/Office/TicketCrudTest.php
git commit -m "feat: add office ticket list, card, and assignment"
```

---

### Task 6: Дашборд и занятость специалистов

**Files:**
- Create: `app/Enums/SpecialistPresence.php`
- Create: `app/Services/SpecialistPresenceResolver.php`
- Create: `app/Services/DashboardMetrics.php`
- Create: `app/Http/Controllers/Office/DashboardController.php`
- Create: `resources/views/office/dashboard.blade.php`
- Create: `tests/Unit/SpecialistPresenceResolverTest.php`
- Create: `tests/Feature/Office/DashboardTest.php`
- Modify: `routes/web.php` — заменить заглушку `/dashboard`

**Interfaces:**
- Consumes: `Ticket`, `TicketStatus`, `User`
- Produces:
  - `SpecialistPresence` enum: `Free`, `EnRoute`, `OnSite`, `FinishingAct` со labels «Свободен», «В пути», «На объекте», «Завершает акт»
  - `SpecialistPresenceResolver::for(User $specialist): SpecialistPresence` — среди незакрытых заявок специалиста (`status in en_route, arrived, in_progress, awaiting_act`) выбрать приоритет `in_progress > arrived > en_route > awaiting_act`; если таких нет — `Free`
  - `DashboardMetrics::forDay(Carbon $day): array{new: int, in_work: int, closed: int, overdue: int}`
    - `new` — `status=new` (без фильтра по дню создания: счётчик «новые» как открытый пул; **уточнение спеки «за сегодня»**: новые = `status=new` И `created_at` за календарный день `$day` по timezone приложения)
    - `in_work` — статусы assigned, en_route, arrived, in_progress, awaiting_act (текущие, не только за день)
    - `closed` — `status=closed` и `closed_at` в календарном дне `$day`
    - `overdue` — `isOverdue` на `$day->endOfDay()` / `now()` если `$day` сегодня

Спека: счётчики **за сегодня**. Реализовать так:

- новые: `status=new` и `created_at` ∈ сегодня
- в работе: текущие assigned+en_route+arrived+in_progress+awaiting_act (живой столбец оперативки)
- завершено: closed_at ∈ сегодня
- просрочено: сейчас просрочены и не terminal

- [x] **Step 1: Write the failing test**

`tests/Unit/SpecialistPresenceResolverTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Enums\SpecialistPresence;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SpecialistPresenceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialistPresenceResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_when_no_active_field_tickets(): void
    {
        $s = User::factory()->specialist()->create();
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::Assigned]);

        $this->assertSame(SpecialistPresence::Free, (new SpecialistPresenceResolver)->for($s));
    }

    public function test_on_site_beats_en_route(): void
    {
        $s = User::factory()->specialist()->create();
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::EnRoute, 'number' => 1001]);
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::InProgress, 'number' => 1002]);

        $this->assertSame(SpecialistPresence::OnSite, (new SpecialistPresenceResolver)->for($s));
    }

    public function test_awaiting_act_is_finishing_act(): void
    {
        $s = User::factory()->specialist()->create();
        Ticket::factory()->create(['specialist_id' => $s->id, 'status' => TicketStatus::AwaitingAct]);

        $this->assertSame(SpecialistPresence::FinishingAct, (new SpecialistPresenceResolver)->for($s));
    }
}
```

`tests/Feature/Office/DashboardTest.php`: диспетчер видит «Новых заявок» / «В работе» / «Завершено» / «Просрочено» с числами; специалист `GET /dashboard` 403; руководитель 200. Создать фикстуры под сегодня.

- [x] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=SpecialistPresenceResolverTest
php artisan test --filter=DashboardTest
```

Expected: FAIL.

- [x] **Step 3: Write minimal implementation**

Дашборд: четыре карточки с числами, таблица активных специалистов (`role=specialist`, `is_active`) с цветной точкой: зелёный OnSite, жёлтый EnRoute, серый Free, синий FinishingAct.

- [x] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=SpecialistPresenceResolverTest
php artisan test --filter=DashboardTest
```

Expected: PASS.

- [ ] **Step 5: Commit** (тесты прогнаны; коммит не делался — ждать явной просьбы)

```bash
git add app/Enums/SpecialistPresence.php app/Services/SpecialistPresenceResolver.php app/Services/DashboardMetrics.php app/Http/Controllers/Office/DashboardController.php resources/views/office/dashboard.blade.php tests/Unit/SpecialistPresenceResolverTest.php tests/Feature/Office/DashboardTest.php routes/web.php
git commit -m "feat: add office dashboard with specialist presence"
```

---

### Task 7: Календарь выездов (день и неделя)

**Files:**
- Create: `app/Http/Controllers/Office/CalendarController.php`
- Create: `resources/views/office/calendar/index.blade.php`
- Create: `tests/Feature/Office/CalendarTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `Ticket` с `planned_at`, `specialist`
- Produces: `GET /calendar?view=day|week&date=Y-m-d` (default day, today). Показывает заявки не cancelled, сгруппированные по специалисту и времени. Клик — карточка `/tickets/{id}`. Специалист 403.

- [ ] **Step 1: Write the failing test**

```php
public function test_week_view_shows_ticket_on_planned_day(): void
{
    $dispatcher = User::factory()->dispatcher()->create();
    $ticket = Ticket::factory()->create([
        'planned_at' => '2026-09-14 09:00:00',
        'number' => 1542,
        'status' => TicketStatus::Assigned,
    ]);

    $this->actingAs($dispatcher)
        ->get('/calendar?view=week&date=2026-09-14')
        ->assertOk()
        ->assertSee('1542');
}

public function test_cancelled_tickets_are_hidden_from_calendar(): void
{
    $dispatcher = User::factory()->dispatcher()->create();
    Ticket::factory()->create([
        'planned_at' => '2026-09-14 09:00:00',
        'number' => 1542,
        'status' => TicketStatus::Cancelled,
    ]);

    $this->actingAs($dispatcher)
        ->get('/calendar?view=day&date=2026-09-14')
        ->assertOk()
        ->assertDontSee('1542');
}
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=CalendarTest
```

Expected: FAIL.

- [ ] **Step 3: Write minimal implementation**

Неделя: пн–вс от `date`. День: колонки часов 07:00–20:00, заявка в слоте `planned_at`. Ссылки day/week.

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=CalendarTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Office/CalendarController.php resources/views/office/calendar tests/Feature/Office/CalendarTest.php routes/web.php
git commit -m "feat: add dispatch calendar day and week views"
```

---

### Task 8: Сотрудники только для руководителя

**Files:**
- Create: `app/Policies/UserPolicy.php`
- Create: `app/Http/Controllers/Office/UserController.php`
- Create: `resources/views/office/users/index.blade.php`, `create.blade.php`, `edit.blade.php`
- Create: `tests/Feature/Office/UserManagementTest.php`
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `UserRole`, `User`
- Produces: `GET/POST /users`, `PUT /users/{user}` только `manager`. Поля: name, email, password (на create обязателен, на edit опционален), role, phone, is_active. Диспетчер — 403. Нельзя отключить самого себя.

- [ ] **Step 1: Write the failing test**

```php
public function test_manager_can_create_specialist(): void
{
    $manager = User::factory()->manager()->create();
    $this->actingAs($manager)->post('/users', [
        'name' => 'Иван',
        'email' => 'ivan@fs.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'specialist',
        'phone' => '',
        'is_active' => '1',
    ])->assertRedirect();
    $this->assertDatabaseHas('users', ['email' => 'ivan@fs.test', 'role' => 'specialist']);
}

public function test_dispatcher_cannot_create_user(): void
{
    $dispatcher = User::factory()->dispatcher()->create();
    $this->actingAs($dispatcher)->post('/users', [
        'name' => 'X', 'email' => 'x@fs.test', 'password' => 'password',
        'password_confirmation' => 'password', 'role' => 'specialist',
    ])->assertForbidden();
}
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=UserManagementTest
```

Expected: FAIL.

- [ ] **Step 3: Write minimal implementation**

`UserPolicy::create/update` — `$user->role === Manager`. Ссылка «Сотрудники» в office layout только для manager.

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=UserManagementTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Policies/UserPolicy.php app/Http/Controllers/Office/UserController.php resources/views/office/users tests/Feature/Office/UserManagementTest.php routes/web.php resources/views/layouts/office.blade.php
git commit -m "feat: add manager employee directory"
```

---

### Task 9: Полевой экран специалиста, маршрут, статусы, гео

**Files:**
- Create: `app/Http/Controllers/Field/TodayController.php`
- Create: `app/Http/Controllers/Field/TicketController.php`
- Create: `app/Http/Controllers/Field/TicketTransitionController.php`
- Create: `resources/views/layouts/field.blade.php`
- Create: `resources/views/field/today.blade.php`
- Create: `resources/views/field/tickets/show.blade.php`
- Create: `resources/js/field-status.js`
- Create: `tests/Feature/Field/TodayAndTransitionTest.php`
- Modify: `vite.config.js` / `resources/js/app.js` — подключить `field-status.js` на field layout
- Modify: `routes/web.php`

**Interfaces:**
- Consumes: `TicketStatusService::transition`, `TicketPolicy::view`
- Produces:
  - `GET /field/today` — заявки текущего специалиста с `planned_at` сегодня, не cancelled, сортировка по `planned_at`; чужие не видны
  - `GET /field/tickets/{ticket}` — 403 если не назначен этому специалисту (и не office: office пользуется `/tickets/{id}`)
  - Ссылка маршрута: если `site.lat` и `site.lng` — `https://yandex.ru/maps/?rtext=~{lat},{lng}&rtt=auto`; иначе `https://yandex.ru/maps/?text={urlencode(address)}`
  - `POST /field/tickets/{ticket}/transition` body: `status`, опционально `lat`, `lng`. Без сети клиентский JS не шлёт успешно и показывает «Нет связи, статус не изменён»
  - Кнопки только следующего статуса; повтор текущего не рисуем отдельной кнопкой (сервер всё равно no-op)

- [ ] **Step 1: Write the failing test**

```php
public function test_today_lists_only_own_jobs_for_today(): void
{
    $me = User::factory()->specialist()->create();
    $other = User::factory()->specialist()->create();
    Ticket::factory()->create([
        'specialist_id' => $me->id,
        'planned_at' => now()->setTime(9, 0),
        'number' => 1001,
        'status' => TicketStatus::Assigned,
    ]);
    Ticket::factory()->create([
        'specialist_id' => $other->id,
        'planned_at' => now()->setTime(10, 0),
        'number' => 1002,
        'status' => TicketStatus::Assigned,
    ]);
    Ticket::factory()->create([
        'specialist_id' => $me->id,
        'planned_at' => now()->addDay(),
        'number' => 1003,
        'status' => TicketStatus::Assigned,
    ]);

    $this->actingAs($me)->get('/field/today')
        ->assertOk()
        ->assertSee('1001')
        ->assertDontSee('1002')
        ->assertDontSee('1003');
}

public function test_specialist_posts_arrived_with_coordinates(): void
{
    $me = User::factory()->specialist()->create();
    $ticket = Ticket::factory()->create([
        'specialist_id' => $me->id,
        'status' => TicketStatus::EnRoute,
    ]);
    $ticket->site->update(['lat' => 53.35, 'lng' => 83.78]);

    $this->actingAs($me)->post('/field/tickets/'.$ticket->id.'/transition', [
        'status' => TicketStatus::Arrived->value,
        'lat' => 53.35,
        'lng' => 83.78,
    ])->assertRedirect();

    $this->assertSame(TicketStatus::Arrived, $ticket->fresh()->status);
}
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=TodayAndTransitionTest
```

Expected: FAIL.

- [ ] **Step 3: Write minimal implementation**

Field layout — крупные кнопки. «Прибыл» вызывает `navigator.geolocation.getCurrentPosition` (timeout 8s); в любом исходе (успех, ошибка, отказ) POST уходит: с lat/lng или без. Журнал на карточке: если событие arrived без lat — текст «без координат».

`field-status.js`:

```javascript
document.querySelectorAll('[data-status-form]').forEach((form) => {
  form.addEventListener('submit', async (e) => {
    if (!navigator.onLine) {
      e.preventDefault();
      alert('Нет связи, статус не изменён');
    }
  });
});
```

Для прибытия — отдельный обработчик: preventDefault, geolocation, затем form.submit() с hidden lat/lng.

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=TodayAndTransitionTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Field resources/views/layouts/field.blade.php resources/views/field resources/js/field-status.js tests/Feature/Field/TodayAndTransitionTest.php routes/web.php
git commit -m "feat: add specialist today list and field transitions"
```

---

### Task 10: Фото, отчёт, материалы

**Files:**
- Create: `app/Enums/PhotoKind.php`
- Create: `app/Enums/MaterialUnit.php`
- Create: `app/Models/TicketPhoto.php`
- Create: `app/Models/TicketMaterial.php`
- Create: `app/Models/TicketReport.php`
- Create: `app/Http/Controllers/Shared/TicketPhotoController.php`
- Create: `app/Http/Controllers/Shared/TicketReportController.php`
- Create: `database/migrations/2026_09_07_000007_create_ticket_photos_table.php`
- Create: `database/migrations/2026_09_07_000008_create_ticket_materials_table.php`
- Create: `database/migrations/2026_09_07_000009_create_ticket_reports_table.php`
- Create: `tests/Feature/Tickets/TicketMediaTest.php`
- Modify: office и field `show` views — блоки фото/отчёт/материалы
- Modify: `routes/web.php`
- Modify: `TicketStatusService::transition` to `awaiting_act`: требовать существующий `TicketReport.comment` не пустой; иначе `DomainException` «Сначала заполните отчёт»

**Interfaces:**
- Consumes: `TicketPolicy` — office или assigned specialist; после `closed` запись запрещена
- Produces:
  - `PhotoKind`: `before`, `after`, `act`
  - `MaterialUnit`: `pcs` шт, `m` м, `kg` кг
  - `POST /tickets/{ticket}/photos` multipart `kind`, `photo` image max 10240 kb jpeg/png/webp; диск `local` путь `tickets/{id}/{kind}/{uuid}.jpg`; если specialist и `ticket.specialist_id !== auth.id` → 403 + (для JSON ответов очереди) `{message: 'Заявка переназначена'}` — этот endpoint должен уметь `Accept: application/json` для Task 12
  - `PUT /tickets/{ticket}/report` `comment` required string
  - `POST /tickets/{ticket}/materials` `name`, `quantity` numeric, `unit` in pcs|m|kg
  - `DELETE /tickets/{ticket}/materials/{material}`
  - Один `ticket_reports` на заявку (updateOrCreate)

- [ ] **Step 1: Write the failing test**

```php
public function test_specialist_can_upload_before_photo_on_own_ticket(): void
{
    Storage::fake('local');
    $me = User::factory()->specialist()->create();
    $ticket = Ticket::factory()->create(['specialist_id' => $me->id, 'status' => TicketStatus::InProgress]);
    $file = \Illuminate\Http\UploadedFile::fake()->image('before.jpg');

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
        'photo' => \Illuminate\Http\UploadedFile::fake()->image('x.jpg'),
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
            'photo' => \Illuminate\Http\UploadedFile::fake()->image('x.jpg'),
        ])
        ->assertForbidden()
        ->assertJsonFragment(['message' => 'Заявка переназначена']);
}

public function test_too_large_photo_has_validation_error(): void
{
    Storage::fake('local');
    $dispatcher = User::factory()->dispatcher()->create();
    $ticket = Ticket::factory()->create(['status' => TicketStatus::InProgress]);
    $file = \Illuminate\Http\UploadedFile::fake()->create('big.jpg', 11000, 'image/jpeg');

    $this->actingAs($dispatcher)->post('/tickets/'.$ticket->id.'/photos', [
        'kind' => 'after',
        'photo' => $file,
    ])->assertSessionHasErrors('photo');
}

public function test_in_progress_to_awaiting_act_requires_comment(): void
{
    $me = User::factory()->specialist()->create();
    $ticket = Ticket::factory()->create(['specialist_id' => $me->id, 'status' => TicketStatus::InProgress]);

    $this->expectException(\DomainException::class);
    app(\App\Services\TicketStatusService::class)->transition($ticket, $me, TicketStatus::AwaitingAct);
}
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=TicketMediaTest
```

Expected: FAIL.

- [ ] **Step 3: Write minimal implementation**

Валидация photo: `required|file|image|max:10240|mimes:jpeg,jpg,png,webp`. Сообщение: «Файл слишком большой или это не изображение».

Переход в `awaiting_act` в `TicketStatusService` после проверки роли: `filled($ticket->report?->comment)`.

UI: input `capture="environment"` для камеры; альбомы До / После / Акт.

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=TicketMediaTest
php artisan test --filter=TicketStatusServiceTest
```

Expected: PASS (старые тесты статуса тоже зелёные; если переход в awaiting_act появится в старых тестах — поправить фикстуры комментарием).

- [ ] **Step 5: Commit**

```bash
git add app/Enums/PhotoKind.php app/Enums/MaterialUnit.php app/Models/TicketPhoto.php app/Models/TicketMaterial.php app/Models/TicketReport.php app/Http/Controllers/Shared app/Services/TicketStatusService.php database/migrations tests/Feature/Tickets/TicketMediaTest.php resources/views
git commit -m "feat: add ticket photos, report, and materials"
```

---

### Task 11: Закрытие заявки и проверки комплекта

**Files:**
- Create: `tests/Feature/Tickets/TicketCloseTest.php`
- Modify: `app/Services/TicketStatusService.php` — метод `close(Ticket $ticket, User $actor): void`
- Modify: `app/Http/Controllers/Office/TicketTransitionController.php` и `Field/TicketTransitionController.php` либо `Shared/TicketCloseController.php`
- Modify: show views — кнопка «Закрыть заявку», список недостающего

**Interfaces:**
- Consumes: photos, report, `TicketStatus::AwaitingAct`
- Produces: `TicketStatusService::close`:
  - актёр: office **или** assigned specialist
  - заявка в `awaiting_act` (офис также может закрыть из `awaiting_act` только)
  - иначе DomainException
  - комплект: ≥1 photo before, ≥1 after, ≥1 act, `filled(report.comment)`
  - если не комплект — DomainException с текстом перечисления: «Нельзя закрыть: нет фото до; нет фото после; нет комментария; нет фото акта» (только недостающее)
  - успех: status closed, `closed_at=now()`, `closed_by=actor.id`, событие journal
  - HTTP `POST /tickets/{ticket}/close` ловит DomainException → redirect back с ошибкой; JSON для поля — 422 `{message, missing: []}`

- [ ] **Step 1: Write the failing test**

```php
public function test_close_without_act_photo_fails(): void
{
    $me = User::factory()->specialist()->create();
    $ticket = $this->readyTicket($me); // helper: awaiting_act, report, before+after photos, NO act
    $this->actingAs($me)->post('/tickets/'.$ticket->id.'/close')->assertSessionHasErrors();
    $this->assertSame(TicketStatus::AwaitingAct, $ticket->fresh()->status);
}

public function test_close_with_full_set_writes_event(): void
{
    $me = User::factory()->specialist()->create();
    $ticket = $this->readyTicket($me, withAct: true);
    $this->actingAs($me)->post('/tickets/'.$ticket->id.'/close')->assertRedirect();
    $ticket->refresh();
    $this->assertSame(TicketStatus::Closed, $ticket->status);
    $this->assertNotNull($ticket->closed_at);
    $this->assertSame($me->id, $ticket->closed_by);
    $this->assertDatabaseHas('ticket_events', [
        'ticket_id' => $ticket->id,
        'to_status' => TicketStatus::Closed->value,
    ]);
}

public function test_dispatcher_can_close_with_full_set(): void
{
    $dispatcher = User::factory()->dispatcher()->create();
    $specialist = User::factory()->specialist()->create();
    $ticket = $this->readyTicket($specialist, withAct: true);
    $this->actingAs($dispatcher)->post('/tickets/'.$ticket->id.'/close')->assertRedirect();
    $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
}
```

Helper в тесте создаёт report+фото через модели/Storage::fake, не через HTTP.

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=TicketCloseTest
```

Expected: FAIL — нет `close`.

- [ ] **Step 3: Write minimal implementation**

Метод `missingCloseRequirements(Ticket): array<string>` возвращает человекочитаемые пункты. View: если awaiting_act, показать список галочек комплекта и кнопку disabled пока список не пуст (сервер всё равно проверяет).

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=TicketCloseTest
```

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Services/TicketStatusService.php app/Http/Controllers tests/Feature/Tickets/TicketCloseTest.php resources/views
git commit -m "feat: close tickets only with photos, report, and act photo"
```

---

### Task 12: PDF акта для печати

**Files:**
- Create: `app/Services/ActPdfGenerator.php`
- Create: `app/Http/Controllers/Shared/TicketActController.php`
- Create: `resources/views/acts/ticket.blade.php`
- Create: `tests/Feature/Tickets/ActPdfTest.php`
- Modify: `composer.json` через `composer require barryvdh/laravel-dompdf`
- Modify: `ticket_reports.pdf_path`, `pdf_generated_at`
- Modify: show views — «Скачать акт для печати»

**Interfaces:**
- Consumes: ticket + report + materials + events
- Produces: `ActPdfGenerator::generate(Ticket $ticket): string` путь в storage; требует `filled(report.comment)` и статус не cancelled; **не меняет** `ticket.status`
- PDF A4, крупный шрифт ≥12pt, поля: `config('fieldservice.company_name')`, «Акт №{number}», дата, клиент, адрес, тип работ, комментарий, таблица материалов, ФИО специалиста, строки времени created/assigned/arrived/завершена (in_progress или awaiting_act event time), пустые «Подпись клиента ________ / Подпись специалиста ________»
- `GET /tickets/{ticket}/act.pdf` — stream download `act-{number}.pdf`
- Повторная генерация перезаписывает файл

- [ ] **Step 1: Write the failing test**

```php
public function test_generating_pdf_does_not_close_ticket(): void
{
    $dispatcher = User::factory()->dispatcher()->create();
    $ticket = Ticket::factory()->create(['status' => TicketStatus::AwaitingAct]);
    $ticket->report()->create(['comment' => 'Очистка внутреннего блока.']);

    $this->actingAs($dispatcher)
        ->get('/tickets/'.$ticket->id.'/act.pdf')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->assertSame(TicketStatus::AwaitingAct, $ticket->fresh()->status);
}

public function test_pdf_requires_comment(): void
{
    $dispatcher = User::factory()->dispatcher()->create();
    $ticket = Ticket::factory()->create(['status' => TicketStatus::InProgress]);

    $this->actingAs($dispatcher)->get('/tickets/'.$ticket->id.'/act.pdf')->assertStatus(422);
}

public function test_cancelled_ticket_cannot_get_pdf(): void
{
    $dispatcher = User::factory()->dispatcher()->create();
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Cancelled]);
    $ticket->report()->create(['comment' => 'x']);

    $this->actingAs($dispatcher)->get('/tickets/'.$ticket->id.'/act.pdf')->assertForbidden();
}
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=ActPdfTest
```

Expected: FAIL.

- [ ] **Step 3: Write minimal implementation**

`composer require barryvdh/laravel-dompdf`. Шаблон — простая HTML-таблица, не мобильный layout. Сохранить в `tickets/{id}/act-{number}.pdf`, записать `pdf_path` на report.

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=ActPdfTest
```

Expected: PASS. Content-Type может приходить с charset — assert через `assertTrue(str_contains($response->headers->get('content-type'), 'application/pdf'))` если строгий assert ломается.

- [ ] **Step 5: Commit**

```bash
git add app/Services/ActPdfGenerator.php app/Http/Controllers/Shared/TicketActController.php resources/views/acts composer.json composer.lock tests/Feature/Tickets/ActPdfTest.php
git commit -m "feat: generate printable work-completion PDF"
```

---

### Task 13: PWA и офлайн-очередь фото

**Files:**
- Create: `public/manifest.webmanifest`
- Create: `public/sw.js`
- Create: `public/icons/icon-192.png`, `public/icons/icon-512.png` (простые PNG-иконки)
- Create: `resources/js/photo-queue.js`
- Create: `resources/views/components/pwa-head.blade.php`
- Create: `tests/Feature/Pwa/ManifestTest.php`
- Modify: `resources/views/layouts/field.blade.php` — manifest, register SW, photo-queue
- Modify: `routes/web.php` — `GET /offline` простая страница «Нет сети»
- Modify: `vite` — photo-queue в field bundle

**Interfaces:**
- Consumes: `POST /tickets/{id}/photos` JSON
- Produces:
  - manifest: name `FieldService`, `display: standalone`, `start_url: /field/today`, icons 192/512
  - SW cache: `cache-first` для css/js/icons; `network-first` для `/field/today` и `/field/tickets/*` GET
  - IndexedDB store `photo-queue` records `{id, ticketId, kind, blob, filename, createdAt}`
  - при `online` и `sync` — POST FormData; при 403 с message «Заявка переназначена» — удалить из очереди и `alert`
  - при обрыве — запись остаётся
  - UI: «Ждёт отправки» = число записей очереди по ticketId
  - статусы по-прежнему только онлайн (уже в field-status.js)

Автотест PWA ограничен сервером: манифест 200 и JSON `start_url`. Офлайн-очередь — ручная проверка в конце задачи (чеклист в шаге 4).

- [ ] **Step 1: Write the failing test**

```php
public function test_manifest_is_public_and_standalone(): void
{
    $this->get('/manifest.webmanifest')
        ->assertOk()
        ->assertJsonFragment([
            'name' => 'FieldService',
            'display' => 'standalone',
            'start_url' => '/field/today',
        ]);
}
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=ManifestTest
```

Expected: FAIL.

- [ ] **Step 3: Write minimal implementation**

Положить `manifest.webmanifest` в `public`. В field layout:

```html
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#1f2937">
```

`photo-queue.js`: перехват form[data-photo-form] — сжать canvas maxWidth 1600 jpeg 0.7, если `!navigator.onLine` — idb add и подпись «Ждёт отправки»; если online — обычный POST. `window.addEventListener('online', flushQueue)`.

SW `fetch`: если GET navigation fail → `/offline`.

- [ ] **Step 4: Run tests; ручной чеклист не блокирует commit серверной части**

```bash
php artisan test --filter=ManifestTest
```

Expected: PASS.

Ручной чеклист (зафиксировать в комментарии PR/чата, не в коде): Chrome device mode → Application → manifest; Offline → `/field/today` из cache; отказ GPS на «Прибыл»; фото airplane mode затем online.

- [ ] **Step 5: Commit**

```bash
git add public/manifest.webmanifest public/sw.js public/icons resources/js/photo-queue.js resources/views/layouts/field.blade.php tests/Feature/Pwa
git commit -m "feat: add specialist PWA and offline photo queue"
```

---

### Task 14: Демо-данные Барнаула и выкладка на Timeweb

**Files:**
- Create: `database/seeders/DemoSeeder.php`
- Create: `docs/timeweb-deploy.md`
- Create: `tests/Feature/DemoSeederTest.php`
- Modify: `database/seeders/DatabaseSeeder.php` — вызывать `WorkTypeSeeder`; `DemoSeeder` только если `app()->environment('local')` или явно `db:seed --class=DemoSeeder`
- Modify: `routes/console.php` / `bootstrap/app.php` schedule: `Schedule::command('inspire')->hourly()` **не нужно**; пустой schedule достаточен, просрочка считается на лету. Если добавлен кэш-флаг — не добавлять, спека разрешает расчёт на лету.

**Interfaces:**
- Consumes: все модели
- Produces: `DemoSeeder` создаёт:
  - users: `manager@fs.test`, `dispatcher@fs.test`, `ivan@fs.test`, `petr@fs.test`, `sergey@fs.test` пароль `password`
  - ≥3 клиента и объекта в Барнауле (адреса с lat/lng)
  - ≥10 заявок в разных статусах, номера ≥1001, часть просроченных, часть на сегодня
- `docs/timeweb-deploy.md` — шаги: залить файлы включая vendor, document root `public`, `.env` с `APP_URL=https://...`, `php artisan storage:link`, права на `storage` и `bootstrap/cache`, cron `* * * * * cd /path && php artisan schedule:run`, migrate + `WorkTypeSeeder` + опционально DemoSeeder, `APP_ENV=production`

- [ ] **Step 1: Write the failing test**

```php
public function test_demo_seeder_creates_barnaul_cast(): void
{
    $this->seed(\Database\Seeders\WorkTypeSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);

    $this->assertTrue(User::query()->where('email', 'manager@fs.test')->exists());
    $this->assertSame(3, User::query()->where('role', 'specialist')->count());
    $this->assertGreaterThanOrEqual(3, Client::count());
    $this->assertGreaterThanOrEqual(10, Ticket::count());
    $this->assertTrue(Site::query()->where('address', 'like', '%Барнаул%')->exists());
}
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=DemoSeederTest
```

Expected: FAIL.

- [ ] **Step 3: Write minimal implementation**

Демо-заявки явно задают `number` 1001–1010+, статусы по спеке (новая, назначена, выехал, прибыл, в работе, ожидает акт, закрыта, отменена, просроченная assigned). Для закрытой — report, три фото (можно крошечный 1x1 jpeg в storage fake не нужен — в сидере записать валидный файл).

`docs/timeweb-deploy.md` полным текстом шагов, без «и т.д.».

- [ ] **Step 4: Run test to verify it passes**

```bash
php artisan test --filter=DemoSeederTest
php artisan test
```

Expected: весь набор зелёный.

- [ ] **Step 5: Commit**

```bash
git add database/seeders/DemoSeeder.php docs/timeweb-deploy.md tests/Feature/DemoSeederTest.php
git commit -m "feat: add Barnaul demo data and Timeweb deploy guide"
```

---

## Self-review (spec coverage)

| Спека | Задача |
|---|---|
| Laravel 12, сессии, без API/Redis, public root | 1, 14 |
| Роли, редирект, inactive | 1, 8 |
| Клиенты, объекты, 5 типов работ | 2 |
| Номер с 1001, просрочка | 3 |
| Журнал, переходы, гео с fallback, no-op дубля, переназначение | 4, 9 |
| Офис CRUD, фильтры, правка до выехал | 5 |
| Дашборд счётчики и лента специалистов | 6 |
| Календарь день/неделя | 7 |
| Сотрудники только руководитель | 8 |
| Сегодня, Яндекс, полевые кнопки | 9 |
| Фото до/после/акт, отчёт, материалы, лимит файла, переназначение | 10 |
| Закрытие комплектом, офис тоже закрывает | 11 |
| PDF не закрывает, читаемый акт, мокрая подпись через фото | 12 + 10/11 |
| PWA, кэш сегодня, очередь фото, статусы только онлайн | 13 |
| Демо Барнаул, Timeweb cron/storage/env | 14 |
| Нет Telegram/1С/трека/электронной подписи | не делается |

Исправлено при составлении: тест дубля статуса в Task 4 не должен требовать одновременно count 1 и 0. Закрытие вынесено из `transition` в `close()`, чтобы PDF и awaiting_act не путались. «Новые за сегодня» = status new + created_at сегодня; «в работе» = живой пул полевых статусов.
