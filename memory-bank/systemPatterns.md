# Архитектура и соглашения

- Один Laravel-монолит, Blade, сессии. Отдельного JSON API нет (исключение: JSON-ответ загрузки фото для офлайн-очереди).
- Офис: `app/Http/Controllers/Office/*`, шаблоны `resources/views/office`.
- Поле: `app/Http/Controllers/Field/*`, шаблоны `resources/views/field`.
- Общие загрузки/акт: `app/Http/Controllers/Shared/*`.
- Домен статусов только в `TicketStatusService`, не в контроллерах.
- Роли: enum `UserRole` (`manager` / `dispatcher` / `specialist`).
- Middleware: `active`, `role:manager,dispatcher` (и аналоги).
- Файлы в `storage`, в БД — путь. PDF — DomPDF.
- Просрочка считается на лету: `planned_at < now()` и статус не `closed`/`cancelled`.
- Занятость мастера не хранится: считается по его незакрытым заявкам.
- UI на русском. Карты — Яндекс.
- TDD: сначала падающий Feature/Unit-тест, потом код.
- План из 14 этапов закрыт. Новые улучшения — по одному, только после одобрения пользователя.
- На Timeweb веб-корень — `public_html` сайта FieldService; вход Laravel — корневой `index.php`, не только `public/index.php`.
