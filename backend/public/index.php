<?php

declare(strict_types=1);

// Підтримка PHP built-in server (php -S 127.0.0.1:8000 -t backend/public backend/public/index.php)
if (PHP_SAPI === 'cli-server') {
    $requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $staticFile = __DIR__ . $requestedPath;
    if ($requestedPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Response.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'ProductRepository.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'PromoRepository.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'OrderRepository.php';

Response::applyCorsHeaders();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($rawPath, $scriptDir)) {
    $rawPath = substr($rawPath, strlen($scriptDir)) ?: '/';
}
$path = '/' . trim($rawPath, '/');
if ($path === '//') {
    $path = '/';
}

try {
    $pdo = getDatabaseConnection(true);
    $productsRepo = new ProductRepository($pdo);
    $promoRepo = new PromoRepository($pdo);
    $ordersRepo = new OrderRepository($pdo, $promoRepo);

    // GET / або GET /api — огляд API
    if ($method === 'GET' && ($path === '/' || $path === '/api')) {
        Response::json([
            'name' => 'КосмоСвіт Store PHP REST API',
            'version' => '1.0.0',
            'database' => 'SQLite (PDO)',
            'phpVersion' => PHP_VERSION,
            'endpoints' => [
                'GET /api/health' => 'Стан сервера та статистика бази даних SQLite',
                'GET /api/products' => 'Каталог товарів і послуг (параметри: category, search, sort)',
                'GET /api/products/{id|slug}' => 'Деталі одного товару за числовим ID або slug',
                'POST /api/products' => 'Додати новий товар у базу даних SQLite',
                'GET /api/categories' => 'Перелік категорій із кількістю товарів',
                'GET /api/promo' => 'Активні промокоди з бази даних',
                'POST /api/promo/validate' => 'Перевірити промокод ({ "code": "COSMOS10" })',
                'GET /api/orders' => 'Список останніх замовлень із бази даних',
                'POST /api/orders' => 'Оформити нове замовлення з серверною перевіркою цін і промокодів',
            ],
        ]);
    }

    // GET /api/health
    if ($method === 'GET' && $path === '/api/health') {
        $sqliteVersion = (string) $pdo->query('SELECT sqlite_version()')->fetchColumn();
        Response::json([
            'status' => 'ok',
            'service' => 'cosmosvit-php-api',
            'phpVersion' => PHP_VERSION,
            'database' => [
                'engine' => 'SQLite',
                'version' => $sqliteVersion,
                'file' => basename(getDatabasePath()),
            ],
            'stats' => [
                'products' => $productsRepo->countAll(),
                'categories' => count($productsRepo->getCategoriesWithCounts()),
                'promoCodes' => count($promoRepo->listActive()),
                'orders' => $ordersRepo->countAll(),
            ],
            'timestamp' => gmdate('c'),
        ]);
    }

    // GET /api/products — каталог із фільтрацією, пошуком і сортуванням
    if ($method === 'GET' && $path === '/api/products') {
        $category = isset($_GET['category']) ? (string) $_GET['category'] : null;
        $search = isset($_GET['search']) ? (string) $_GET['search'] : null;
        $sort = isset($_GET['sort']) ? (string) $_GET['sort'] : 'default';

        $items = $productsRepo->findAll($category, $search, $sort);
        $categories = $productsRepo->getCategoriesWithCounts();
        $total = $productsRepo->countAll();

        Response::json([
            'data' => $items,
            'meta' => [
                'total' => $total,
                'filtered' => count($items),
                'category' => ($category === null || trim($category) === '') ? 'Усі' : trim($category),
                'search' => trim((string) $search),
                'sort' => $sort,
                'categories' => $categories,
                'source' => 'PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . ' + SQLite',
            ],
        ]);
    }

    // POST /api/products — створення товару в БД
    if ($method === 'POST' && $path === '/api/products') {
        $body = Response::readJsonBody();
        $created = $productsRepo->create($body);
        Response::json([
            'data' => $created,
            'message' => 'Товар успішно додано до каталогу SQLite.',
        ], 201);
    }

    // GET /api/products/{idOrSlug}
    if ($method === 'GET' && preg_match('#^/api/products/([^/]+)$#', $path, $matches) === 1) {
        $identifier = rawurldecode($matches[1]);
        $product = $productsRepo->findOne($identifier);

        if ($product === null) {
            Response::error("Товар «{$identifier}» не знайдено.", 404);
        }

        Response::json(['data' => $product]);
    }

    // GET /api/categories
    if ($method === 'GET' && $path === '/api/categories') {
        $categories = $productsRepo->getCategoriesWithCounts();
        Response::json([
            'data' => $categories,
            'meta' => [
                'totalCategories' => count($categories),
                'totalProducts' => $productsRepo->countAll(),
            ],
        ]);
    }

    // GET /api/promo
    if ($method === 'GET' && $path === '/api/promo') {
        Response::json([
            'data' => $promoRepo->listActive(),
        ]);
    }

    // POST /api/promo/validate
    if ($method === 'POST' && $path === '/api/promo/validate') {
        $body = Response::readJsonBody();
        $code = strtoupper(trim((string) ($body['code'] ?? '')));

        if ($code === '') {
            Response::error('Введіть промокод (наприклад, COSMOS10).', 422);
        }

        $promo = $promoRepo->findActiveByCode($code);
        if ($promo === null) {
            Response::error(
                "Промокод «{$code}» не знайдено. Спробуйте COSMOS10, ASTRO15 або MARS20.",
                404
            );
        }

        Response::json([
            'data' => $promo,
            'message' => "Промокод {$promo['code']} активовано: знижка {$promo['discountPercent']}%!",
        ]);
    }

    // GET /api/orders
    if ($method === 'GET' && $path === '/api/orders') {
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;
        $orders = $ordersRepo->findRecent($limit);
        Response::json([
            'data' => $orders,
            'meta' => [
                'total' => $ordersRepo->countAll(),
                'returned' => count($orders),
            ],
        ]);
    }

    // POST /api/orders
    if ($method === 'POST' && $path === '/api/orders') {
        $body = Response::readJsonBody();
        $order = $ordersRepo->create($body);
        Response::json([
            'data' => $order,
            'message' => "Замовлення {$order['orderNumber']} успішно збережено у базі даних.",
        ], 201);
    }

    Response::error("Маршрут {$method} {$path} не знайдено.", 404);
} catch (Throwable $exception) {
    error_log('[CosmoSvit API Error] ' . $exception->getMessage());
    Response::error(
        'Внутрішня помилка сервера під час обробки запиту.',
        500,
        ['reason' => $exception->getMessage()]
    );
}
