<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Http\Response;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\PromoRepository;

final class HealthController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly PromoRepository $promos,
        private readonly OrderRepository $orders,
    ) {}

    public function apiIndex(): Response
    {
        return Response::json([
            'name' => 'КосмоСвіт Store PHP REST API',
            'version' => '1.1.0',
            'database' => 'SQLite / MySQL (PDO)',
            'phpVersion' => PHP_VERSION,
            'contract' => 'docs/API.md',
            'endpoints' => [
                'GET /api/health' => 'Стан сервера та статистика бази даних',
                'GET /api/products' => 'Каталог товарів і послуг (category, search, sort)',
                'GET /api/products/{id}' => 'Деталі одного товару за ID або slug',
                'GET /api/products/{id}/related' => 'До 3 схожих товарів тієї ж категорії',
                'POST /api/products' => 'Додати новий товар у базу даних',
                'GET /api/categories' => 'Перелік категорій із кількістю позицій',
                'GET /api/promo' => 'Активні промокоди з бази даних',
                'POST /api/promo/validate' => 'Перевірити промокод ({ "code": "COSMOS10" })',
                'GET /api/orders' => 'Список останніх замовлень із бази даних',
                'POST /api/orders' => 'Оформити замовлення з серверною перевіркою цін і транзакцією',
            ],
        ]);
    }

    public function health(): Response
    {
        return Response::json([
            'status' => 'ok',
            'service' => 'cosmosvit-php-api',
            'phpVersion' => PHP_VERSION,
            'database' => [
                'engine' => str_starts_with(Database::getDsn(), 'mysql:') ? 'MySQL' : 'SQLite',
                'version' => $this->orders->getEngineVersion(),
                'file' => basename(Database::getSqlitePath()),
            ],
            'stats' => [
                'products' => $this->products->countAll(),
                'categories' => count($this->products->getCategoriesWithCounts()),
                'promoCodes' => count($this->promos->listActive()),
                'orders' => $this->orders->countAll(),
            ],
            'timestamp' => gmdate('c'),
        ]);
    }
}
