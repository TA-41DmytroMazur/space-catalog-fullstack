<?php

declare(strict_types=1);

/**
 * Автоматичні smoke-тести контракту REST API (docs/API.md).
 * Запуск: php backend/tests/smoke.php  або  cd backend && composer test
 */

$backendRoot = dirname(__DIR__);
$publicDir = $backendRoot . DIRECTORY_SEPARATOR . 'public';
$routerScript = $publicDir . DIRECTORY_SEPARATOR . 'index.php';
$seedScript = $backendRoot . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seed.php';

$tempDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cosmosvit_smoke_' . getmypid() . '.sqlite';
if (is_file($tempDb)) {
    @unlink($tempDb);
}

$port = 18089;
$baseUrl = "http://127.0.0.1:{$port}";

// Підіймаємо тимчасовий PHP-сервер на ізольованій тестовій БД SQLite
$env = array_merge($_ENV, getenv() ?: [], [
    'DB_PATH' => $tempDb,
    'DB_DSN' => 'sqlite:' . $tempDb,
]);

// Ініціалізуємо тестову БД через seed.php
$seedDescriptor = [
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$seedProc = proc_open([PHP_BINARY, $seedScript, '--fresh'], $seedDescriptor, $seedPipes, $backendRoot, $env);
if (!is_resource($seedProc)) {
    fwrite(STDERR, "✗ Не вдалося запустити seed.php\n");
    exit(1);
}
$seedOut = stream_get_contents($seedPipes[1]);
$seedErr = stream_get_contents($seedPipes[2]);
fclose($seedPipes[1]);
fclose($seedPipes[2]);
$seedCode = proc_close($seedProc);
if ($seedCode !== 0) {
    fwrite(STDERR, "✗ Помилка seed.php (код {$seedCode}): {$seedErr}\n{$seedOut}\n");
    exit(1);
}

$serverDescriptor = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$serverProc = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $publicDir, $routerScript],
    $serverDescriptor,
    $serverPipes,
    $backendRoot,
    $env
);

if (!is_resource($serverProc)) {
    fwrite(STDERR, "✗ Не вдалося запустити тимчасовий PHP-сервер для тестів.\n");
    @unlink($tempDb);
    exit(1);
}

$cleanup = static function () use ($serverProc, $serverPipes, $tempDb): void {
    foreach ($serverPipes as $pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    if (is_resource($serverProc)) {
        proc_terminate($serverProc);
        proc_close($serverProc);
    }
    if (is_file($tempDb)) {
        @unlink($tempDb);
    }
};
register_shutdown_function($cleanup);

/**
 * @return array{status: int, headers: array<string, string>, body: mixed}
 */
function httpRequest(string $method, string $url, ?array $jsonBody = null): array
{
    $headers = ["Accept: application/json"];
    $content = '';
    if ($jsonBody !== null) {
        $headers[] = "Content-Type: application/json";
        $content = json_encode($jsonBody, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $content,
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);

    $raw = @file_get_contents($url, false, $context);
    $responseHeaders = $http_response_header ?? [];

    $status = 0;
    $parsedHeaders = [];
    foreach ($responseHeaders as $idx => $line) {
        if ($idx === 0 && preg_match('#HTTP/\S+\s+(\d{3})#', $line, $m) === 1) {
            $status = (int) $m[1];
            continue;
        }
        $pos = strpos($line, ':');
        if ($pos !== false) {
            $name = strtolower(trim(substr($line, 0, $pos)));
            $parsedHeaders[$name] = trim(substr($line, $pos + 1));
        }
    }

    $decoded = null;
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
    }

    return [
        'status' => $status,
        'headers' => $parsedHeaders,
        'body' => $decoded,
    ];
}

// Чекаємо старту PHP-сервера (до 3 секунд)
$ready = false;
for ($i = 0; $i < 30; $i++) {
    $probe = httpRequest('GET', "{$baseUrl}/api/health");
    if ($probe['status'] === 200) {
        $ready = true;
        break;
    }
    usleep(100_000);
}

if (!$ready) {
    fwrite(STDERR, "✗ Тимчасовий PHP-сервер не відповів на /api/health.\n");
    exit(1);
}

$passed = 0;
$failed = 0;

function runTest(string $label, callable $assertion): void
{
    global $passed, $failed;
    try {
        $assertion();
        echo "✓ {$label}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "✗ {$label} — {$e->getMessage()}\n";
        $failed++;
    }
}

function assertTrue(bool $cond, string $message): void
{
    if (!$cond) {
        throw new RuntimeException($message);
    }
}

// 1. Health
runTest('GET /api/health → 200 (SQLite + 16 товарів)', static function () use ($baseUrl): void {
    $res = httpRequest('GET', "{$baseUrl}/api/health");
    assertTrue($res['status'] === 200, "Очікували 200, отримали {$res['status']}");
    assertTrue(($res['body']['status'] ?? '') === 'ok', 'status має бути ok');
    assertTrue(($res['body']['stats']['products'] ?? 0) === 16, 'Очікували 16 товарів');
});

// 2. Full catalog
runTest('GET /api/products → 200 і 16 товарів', static function () use ($baseUrl): void {
    $res = httpRequest('GET', "{$baseUrl}/api/products");
    assertTrue($res['status'] === 200, "Очікували 200, отримали {$res['status']}");
    assertTrue(count($res['body']['data'] ?? []) === 16, 'Очікували 16 товарів');
});

// 3. Category filter
runTest('GET /api/products?category=Постери → 200 і 5 постерів', static function () use ($baseUrl): void {
    $res = httpRequest('GET', "{$baseUrl}/api/products?category=" . rawurlencode('Постери'));
    assertTrue($res['status'] === 200, "Очікували 200, отримали {$res['status']}");
    $items = $res['body']['data'] ?? [];
    assertTrue(count($items) === 5, 'Очікували 5 постерів, отримали ' . count($items));
    foreach ($items as $item) {
        assertTrue(($item['category'] ?? '') === 'Постери', 'Усі товари мають бути з категорії Постери');
    }
});

// 4. SQL Injection protection
runTest("SQL-ін'єкція в category (' OR '1'='1) → 200 і 0 товарів", static function () use ($baseUrl): void {
    $payload = "' OR '1'='1";
    $res = httpRequest('GET', "{$baseUrl}/api/products?category=" . rawurlencode($payload));
    assertTrue($res['status'] === 200, "Очікували 200, отримали {$res['status']}");
    assertTrue(count($res['body']['data'] ?? []) === 0, 'SQL-ін’єкція не має повертати товари!');
});

// 5. Cyrillic case-insensitive search
runTest('Кириличний пошук ?search=марс → 200 і 2 товари', static function () use ($baseUrl): void {
    $res = httpRequest('GET', "{$baseUrl}/api/products?search=" . rawurlencode('марс'));
    assertTrue($res['status'] === 200, "Очікували 200, отримали {$res['status']}");
    assertTrue(count($res['body']['data'] ?? []) === 2, 'Очікували 2 товари з «Марс»');
});

// 6. Single product + 404
runTest('GET /api/products/1 → 200 та GET /api/products/999 → 404', static function () use ($baseUrl): void {
    $ok = httpRequest('GET', "{$baseUrl}/api/products/1");
    assertTrue($ok['status'] === 200 && ($ok['body']['data']['id'] ?? 0) === 1, 'Товар #1 має повернути 200');
    $missing = httpRequest('GET', "{$baseUrl}/api/products/999");
    assertTrue($missing['status'] === 404, "Очікували 404, отримали {$missing['status']}");
});

// 7. Related products endpoint
runTest('GET /api/products/1/related → 200 (≤ 3 товари тієї ж категорії) і 404 для 999', static function () use ($baseUrl): void {
    $res = httpRequest('GET', "{$baseUrl}/api/products/1/related");
    assertTrue($res['status'] === 200, "Очікували 200, отримали {$res['status']}");
    $items = $res['body']['data'] ?? [];
    assertTrue(count($items) > 0 && count($items) <= 3, 'Має бути від 1 до 3 схожих товарів');
    foreach ($items as $item) {
        assertTrue(($item['id'] ?? 0) !== 1, 'Сам товар не має потрапляти у related');
        assertTrue(($item['category'] ?? '') === 'Постери', 'Схожі товари мають бути з тієї ж категорії');
    }
    $missing = httpRequest('GET', "{$baseUrl}/api/products/999/related");
    assertTrue($missing['status'] === 404, 'Для неіснуючого ID очікували 404');
});

// 8. Promo validation
runTest('POST /api/promo/validate (COSMOS10 → 200, FAKE → 404)', static function () use ($baseUrl): void {
    $ok = httpRequest('POST', "{$baseUrl}/api/promo/validate", ['code' => 'cosmos10']);
    assertTrue($ok['status'] === 200 && ($ok['body']['data']['discountPercent'] ?? 0) === 10, 'COSMOS10 має давати 10%');
    $bad = httpRequest('POST', "{$baseUrl}/api/promo/validate", ['code' => 'FAKE99']);
    assertTrue($bad['status'] === 404, 'Неіснуючий промокод має повертати 404');
});

// 9. Order creation (server ignores forged client price!)
runTest('POST /api/orders → 201, сума рахується з бази (ігнорує підроблену ціну 1 грн)', static function () use ($baseUrl): void {
    $res = httpRequest('POST', "{$baseUrl}/api/orders", [
        'fullName' => 'Дмитро Мазур',
        'email' => 'dmytro@example.com',
        'phone' => '+380671234567',
        'deliveryMethod' => 'nova-poshta',
        'address' => 'м. Київ, відділення № 12',
        'promoCode' => 'COSMOS10',
        'items' => [
            ['id' => 1, 'quantity' => 2, 'price' => 1], // підроблена ціна 1 грн має бути проігнорована!
        ],
    ]);
    assertTrue($res['status'] === 201, "Очікували 201, отримали {$res['status']}");
    assertTrue(($res['body']['data']['subtotal'] ?? 0) === 780, 'Сума без знижки має бути 2 × 390 = 780');
    assertTrue(($res['body']['data']['finalTotal'] ?? 0) === 702, 'Сума зі знижкою 10% має бути 702');
});

// 10. Order validation 422
runTest('POST /api/orders з порожніми полями → 422', static function () use ($baseUrl): void {
    $res = httpRequest('POST', "{$baseUrl}/api/orders", [
        'fullName' => '',
        'email' => 'bad',
        'phone' => '123',
        'items' => [],
    ]);
    assertTrue($res['status'] === 422, "Очікували 422, отримали {$res['status']}");
    assertTrue(!empty($res['body']['error']['details']), 'Має повертатися список помилок по полях');
});

// 11. Unsupported HTTP method → 405
runTest('DELETE /api/products → 405 Method Not Allowed', static function () use ($baseUrl): void {
    $res = httpRequest('DELETE', "{$baseUrl}/api/products");
    assertTrue($res['status'] === 405, "Очікували 405, отримали {$res['status']}");
    assertTrue(isset($res['headers']['allow']), 'Має бути заголовок Allow');
});

// 12. CORS preflight OPTIONS → 204
runTest('OPTIONS /api/products (preflight) → 204 + CORS', static function () use ($baseUrl): void {
    $res = httpRequest('OPTIONS', "{$baseUrl}/api/products");
    assertTrue($res['status'] === 204, "Очікували 204, отримали {$res['status']}");
    assertTrue(isset($res['headers']['access-control-allow-origin']), 'Має бути заголовок Access-Control-Allow-Origin');
});

echo PHP_EOL;
if ($failed === 0) {
    echo "Усе зелене: {$passed}/{$passed} тестів пройдено!\n";
    exit(0);
}

echo "Провалено тестів: {$failed} (пройдено: {$passed})\n";
exit(1);
