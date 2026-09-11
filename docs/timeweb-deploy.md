# Выкладка FieldService на виртуальный хостинг Timeweb

Корень сайта — каталог `public`. HTTPS обязателен: без него не работают геолокация, камера и установка PWA. Redis и демоны очередей не используются.

## Что нужно заранее

- PHP 8.2 или 8.3 с расширениями: `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` (для PDF акта).
- Composer и Node.js на **локальной** машине (на виртуальном хостинге Composer часто недоступен).
- Домен, привязанный к аккаунту Timeweb.
- Доступ в панель Timeweb, FTP/SFTP и по возможности SSH.

## 1. Сборка на локальной машине

В корне проекта:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Должны появиться `vendor/` и `public/build/` (Vite). Эти каталоги нужно залить на хостинг.

Не заливайте: `node_modules/`, `.git/`, `.env`, `storage/logs/*`, `storage/framework/cache/data/*`.

## 2. База MySQL в панели Timeweb

1. Откройте раздел «Базы данных» → создайте MySQL.
2. Запомните хост, имя базы, пользователя и пароль.
3. Пользователю выдайте права на эту базу.

## 3. Файлы на хостинг

Залейте проект по FTP/SFTP так, чтобы на сервере была та же структура, что локально, **включая** `vendor/` и `public/build/`.

Типичный путь: `/home/uXXXXX/domains/example.ru/` или каталог сайта в панели.

## 4. Корень сайта — `public`

В панели Timeweb: сайт / домен → «Корневая директория» (Document Root) → укажите каталог `public` проекта.

Пример: если проект лежит в `/home/uXXXXX/fieldservice`, корень сайта — `/home/uXXXXX/fieldservice/public`.

Проверьте, что в `public` есть `.htaccess` Laravel (перенаправление на `index.php`).

## 5. Файл `.env` на сервере

Скопируйте `.env.example` в `.env` на сервере и заполните. Не копируйте локальный `.env` с `APP_DEBUG=true`.

Минимальный набор:

```env
APP_NAME=FieldService
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://example.ru

APP_LOCALE=ru
APP_FALLBACK_LOCALE=ru

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=имя_базы
DB_USERNAME=пользователь
DB_PASSWORD=пароль

SESSION_DRIVER=database
SESSION_LIFETIME=120

FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=database

MAIL_MAILER=log

COMPANY_NAME=FieldService
```

Подставьте свой HTTPS-домен в `APP_URL` (без слэша в конце). `QUEUE_CONNECTION=sync`: отдельных воркеров очередей нет.

Ключ приложения:

```bash
cd /полный/путь/к/проекту
php artisan key:generate --force
```

Если SSH нет, сгенерируйте ключ локально (`php artisan key:generate --show`) и вставьте значение `APP_KEY=base64:...` в серверный `.env`.

Лимиты PHP для фото (до 10 МБ): в панели Timeweb / `php.ini` задайте `upload_max_filesize=12M` и `post_max_size=12M`.

## 6. Права на запись

Каталоги `storage` и `bootstrap/cache` должны быть доступны PHP на запись.

```bash
cd /полный/путь/к/проекту
chmod -R u+rwX storage bootstrap/cache
```

Если сайт работает от пользователя веб-сервера, выдайте права этому пользователю (в панели Timeweb обычно достаточно 775 на эти каталоги).

## 7. Миграции, типы работ, демо

Один раз при установке:

```bash
cd /полный/путь/к/проекту
php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\WorkTypeSeeder --force
```

Демо Барнаула (три специалиста, заявки в разных статусах) — **только если нужна демонстрация**, не для боевой компании:

```bash
php artisan db:seed --class=Database\\Seeders\\DemoSeeder --force
```

Команда `php artisan db:seed` без `--class` в `production` зальёт только типы работ: `DemoSeeder` вызывается из `DatabaseSeeder` лишь при `APP_ENV=local`.

Учётные записи демо (пароль у всех `password`):

| Роль | Email |
|---|---|
| Руководитель | manager@fs.test |
| Диспетчер | dispatcher@fs.test |
| Специалист | ivan@fs.test |
| Специалист | petr@fs.test |
| Специалист | sergey@fs.test |

После показа смените пароли или удалите демо-пользователей.

## 8. Симлинк storage

```bash
cd /полный/путь/к/проекту
php artisan storage:link
```

Команда создаёт `public/storage` → `storage/app/public`. Если хостинг запрещает симлинки, включите их в панели или создайте ссылку через поддержку Timeweb.

## 9. Cron

В панели Timeweb: «Cron» → задание каждую минуту.

```text
* * * * * cd /полный/путь/к/проекту && php artisan schedule:run >> /dev/null 2>&1
```

Путь — корень Laravel (там, где `artisan`), не `public`. Просрочка заявок считается на лету при открытии экранов; отдельная cron-задача для просрочки не нужна. Планировщик оставлен для штатных команд Laravel.

## 10. Кэш конфигурации

После того как `.env` окончательный:

```bash
cd /полный/путь/к/проекту
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

После любой правки `.env` снова выполните `php artisan config:cache`.

## 11. Проверка после выкладки

1. Откройте `https://example.ru/login` — форма входа, без предупреждения о смешанном содержимом.
2. Войдите руководителем, откройте дашборд.
3. Войдите специалистом с телефона по HTTPS, откройте «Сегодня».
4. Chrome → «Установить приложение» (PWA).
5. Загрузите тестовое фото в заявку.
6. Скачайте PDF акта по заявке — отчёт для этого не нужен.

Если видите 500: смотрите `storage/logs/laravel.log`. Частые причины: нет `APP_KEY`, корень не `public`, нет прав на `storage`, неверные данные MySQL.

## Обновление уже выложенной копии

1. Соберите `vendor` и `public/build` локально.
2. Залейте изменённые файлы (не затирайте серверный `.env` и `storage/app`).
3. На сервере: `php artisan migrate --force` и снова `config:cache` / `route:cache` / `view:cache`.
4. Демо-сидер повторно не запускайте: номера заявок уникальны, пользователи уже есть.
