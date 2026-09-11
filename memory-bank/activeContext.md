# Текущий контекст

**Сейчас:** на карточке клиента под «Объекты» — история закрытых заявок выбранного адреса. Скан подписанного PDF отдельно от шаблона печати. Чистка фото — отдельно.

**Не делать:** коммит, пока пользователь не попросит.

**Следующий:** залить историю объекта на https://cc624439.tw1.ru/ и выполнить `php artisan migrate` (поле `signed_pdf_*` в `ticket_reports`). CSS/`public/build` не нужен.

Файлы: `app/Http/Controllers/Office/ClientController.php`, `app/Http/Controllers/Shared/TicketActScanController.php`, `app/Policies/TicketPolicy.php`, `app/Providers/AppServiceProvider.php`, `app/Models/TicketReport.php`, `app/Services/SiteHistory*.php`, `database/migrations/2026_09_12_000001_add_signed_pdf_to_ticket_reports_table.php`, `resources/views/office/clients/edit.blade.php`, `resources/views/office/clients/partials/history*.blade.php`, `routes/web.php`.
