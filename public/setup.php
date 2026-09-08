<?php

/**
 * Одноразовая установка без SSH/cron (тестовый Timeweb).
 *
 * 1. В серверный .env добавьте строку: SETUP_KEY=длинный_случайный_секрет
 * 2. Откройте: https://ваш-домен/setup.php?key=тот_же_секрет
 * 3. Для демо Барнаула: .../setup.php?key=секрет&demo=1
 * 4. Сразу удалите этот файл с сервера.
 */

use Illuminate\Contracts\Console\Kernel;

if (! is_file(__DIR__.'/../vendor/autoload.php')) {
    http_response_code(500);
    echo 'Нет папки vendor. Залейте vendor.zip и распакуйте в корень проекта.';
    exit;
}

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$expected = (string) env('SETUP_KEY', '');
$given = (string) ($_GET['key'] ?? '');

if ($expected === '' || ! hash_equals($expected, $given)) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$commands = [
    ['migrate', ['--force' => true]],
    ['db:seed', ['--class' => 'Database\\Seeders\\WorkTypeSeeder', '--force' => true]],
];

if (isset($_GET['demo'])) {
    $commands[] = ['db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]];
}

$commands[] = ['storage:link', []];
$commands[] = ['config:cache', []];

foreach ($commands as [$name, $params]) {
    echo "=== {$name} ===\n";
    try {
        $kernel->call($name, $params);
        echo $kernel->output();
    } catch (Throwable $e) {
        echo $e->getMessage()."\n";
    }
    echo "\n";
}

echo "Готово. Удалите public/setup.php с сервера.\n";
