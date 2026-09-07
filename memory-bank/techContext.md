# Стек

- PHP 8.2+, Laravel 12, MySQL (прод Timeweb). Локальные тесты — SQLite in-memory (`phpunit.xml`).
- Laravel Breeze (Blade + Tailwind).
- Хостинг: виртуальный Timeweb, корень сайта `public`, HTTPS обязателен.
- Нет Redis и демонов очередей. Cron: `php artisan schedule:run`.
- PWA: `manifest.webmanifest` + service worker. Очередь фото: IndexedDB.
- Название компании в акте: `config('fieldservice.company_name')`.
- Номера заявок с 1001.

## Локальный запуск

На этой машине PHP и Composer не в PATH. Команды Laravel идут через Docker (образ `composer:2`). Docker Desktop должен быть запущен.

```powershell
docker run --rm -v "${PWD}:/app" -w /app --entrypoint php composer:2 artisan test
docker run --rm -v "${PWD}:/app" -w /app --entrypoint php composer:2 artisan serve --host=0.0.0.0 --port=8000
```

Либо установить PHP 8.3 и Composer в систему, тогда достаточно `php artisan serve` и `php artisan test`.

Фронт: `npm install` и `npm run build`.

Тесты PHPUnit используют SQLite in-memory (`phpunit.xml`).
