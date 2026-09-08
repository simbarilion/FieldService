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

$bases = [];
foreach ([
    __DIR__,
    dirname(__DIR__),
    dirname(__DIR__, 2),
    $_SERVER['DOCUMENT_ROOT'] ?? null,
    isset($_SERVER['SCRIPT_FILENAME']) ? dirname((string) $_SERVER['SCRIPT_FILENAME']) : null,
] as $base) {
    if (is_string($base) && $base !== '') {
        $bases[] = rtrim($base, '/\\');
    }
}
$bases = array_values(array_unique($bases));

$autoload = null;
$tried = [];
foreach ($bases as $base) {
    $path = $base.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'autoload.php';
    $tried[] = $path.' — '.(is_readable($path) ? 'найден' : 'нет');
    if (is_readable($path)) {
        $autoload = $path;
        break;
    }
}

if ($autoload === null) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "PHP не видит файл vendor/autoload.php (папка vendor в файловом менеджере может быть пустой или лежать в другом каталоге).\n\n";
    echo 'Этот скрипт: '.__FILE__."\n";
    echo 'DOCUMENT_ROOT: '.($_SERVER['DOCUMENT_ROOT'] ?? '(нет)')."\n\n";
    echo "Проверенные пути:\n".implode("\n", $tried)."\n";
    echo "\nНужно: setup.php, index.php и vendor/autoload.php в одной папке (рядом с artisan).\n";
    exit;
}

$root = dirname($autoload, 2);
$bootstrap = $root.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'app.php';

if (! is_readable($bootstrap)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Нашёл vendor, но нет bootstrap/app.php: {$bootstrap}\n";
    exit;
}

require $autoload;

$app = require $bootstrap;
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

echo "Готово. Удалите setup.php с сервера.\n";
