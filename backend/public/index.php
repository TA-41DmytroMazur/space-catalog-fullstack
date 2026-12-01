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

$backendRoot = dirname(__DIR__);
$composerAutoload = $backendRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} else {
    // Легкий PSR-4 автозавантажувач (працює навіть без встановленого Composer)
    spl_autoload_register(static function (string $class) use ($backendRoot): void {
        $prefix = 'App\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
        $file = $backendRoot . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}

use App\Controller\HealthController;
use App\Controller\OrderController;
use App\Controller\ProductController;
use App\Controller\PromoController;
use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\PromoRepository;

try {
    $pdo = Database::connect(true);

    $productRepository = new ProductRepository($pdo);
    $promoRepository = new PromoRepository($pdo);
    $orderRepository = new OrderRepository($pdo);

    $healthController = new HealthController($productRepository, $promoRepository, $orderRepository);
    $productController = new ProductController($productRepository);
    $promoController = new PromoController($promoRepository);
    $orderController = new OrderController($orderRepository, $productRepository, $promoRepository);

    $router = new Router();
    $router->get('/', [$healthController, 'apiIndex']);
    $router->get('/api', [$healthController, 'apiIndex']);
    $router->get('/api/health', [$healthController, 'health']);

    $router->get('/api/products', [$productController, 'index']);
    $router->post('/api/products', [$productController, 'store']);
    $router->get('/api/products/{id}/related', [$productController, 'related']);
    $router->get('/api/products/{id}', [$productController, 'show']);

    $router->get('/api/categories', [$productController, 'categories']);

    $router->get('/api/promo', [$promoController, 'index']);
    $router->post('/api/promo/validate', [$promoController, 'validate']);

    $router->get('/api/orders', [$orderController, 'index']);
    $router->post('/api/orders', [$orderController, 'store']);

    $request = Request::fromGlobals();
    $response = $router->dispatch($request);
    $response->send();
} catch (InvalidArgumentException $exception) {
    Response::error($exception->getMessage(), 400)->send();
} catch (Throwable $exception) {
    // Деталі винятку — лише в серверний лог; клієнт ніколи не бачить стек, SQL чи шляхи.
    error_log('[CosmoSvit API Error] ' . (string) $exception);
    Response::error('Внутрішня помилка сервера.', 500)->send();
}
