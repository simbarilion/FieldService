# Стек

- PHP 8.2+ локально и в `composer.json`; на Timeweb стоит **PHP 8.4**. Laravel 12, Blade, сессии.
- Прод: MySQL. Локально и в PHPUnit: SQLite (`phpunit.xml`, in-memory).
- Laravel Breeze + Tailwind. Сборка фронта: `npm run build` → `public/build`.
- Нет Redis, SPA API, Telegram, 1С, SMS. Очередь на проде: `QUEUE_CONNECTION=sync`.
- PWA: `manifest.webmanifest` + service worker. Очередь фото: IndexedDB.
- Название компании в акте: `config('fieldservice.company_name')`.
- Номера заявок с 1001.
- `laravel/pail` и `laravel/sail` в `composer.json` → `dont-discover` (это dev-пакеты, на хостинге их нет).

## Timeweb (боевой сайт)

- Домен: https://cc624439.tw1.ru/
- Сайт в панели: **FieldService**. Веб-корень: **`FieldService/public_html`**. Общий `Home/public_html` к домену не относится.
- Панель не даёт сменить корень на Laravel `public/`. В веб-корне лежат проект целиком и корневые `index.php` + `.htaccess`. Стили Vite лежат в `public/build`; `.htaccess` отдаёт `/build/…` из этой папки. Отдельную копию `build` рядом с `index.php` больше не нужно.
- База: MySQL `cc624439_fieldservice`, хост `localhost`. Сессии и кэш — `database`.
- Тестовый тариф: без SSH и без cron. Миграции — одноразовый `setup.php` в веб-корне (после установки удалить).
- Выкладка: `docs/timeweb-deploy.md`. Секреты (`.env`, пароли) в банк памяти не писать.

## Локальный запуск

PHP и Composer на машине разработки не в PATH. Laravel — через Docker (`composer:2`), Docker Desktop должен быть запущен.

```powershell
docker run --rm -v "${PWD}:/app" -w /app --entrypoint php composer:2 artisan test
docker run --rm -v "${PWD}:/app" -w /app --entrypoint php composer:2 artisan serve --host=0.0.0.0 --port=8000
```

Фронт: `npm install` и `npm run build`.
