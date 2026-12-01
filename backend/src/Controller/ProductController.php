<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\ProductRepository;
use PDOException;

/**
 * Шар Controller: читає запит, валідує дані, обирає HTTP-код (жодного SQL).
 */
final class ProductController
{
    public function __construct(private readonly ProductRepository $products) {}

    public function index(Request $request): Response
    {
        $category = $request->queryString('category');
        $search = $request->queryString('search');
        $sort = $request->queryString('sort', 'default') ?? 'default';

        $items = $this->products->findAll($category, $search, $sort);
        $categories = $this->products->getCategoriesWithCounts();
        $total = $this->products->countAll();

        return Response::json([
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

    public function show(Request $request): Response
    {
        $identifier = (string) ($request->params['id'] ?? '');
        $product = $this->products->findOne($identifier);

        if ($product === null) {
            return Response::error("Товар «{$identifier}» не знайдено.", 404);
        }

        return Response::json(['data' => $product]);
    }

    public function related(Request $request): Response
    {
        $identifier = (string) ($request->params['id'] ?? '');
        $product = $this->products->findOne($identifier);

        if ($product === null) {
            return Response::error("Товар «{$identifier}» не знайдено.", 404);
        }

        $limit = (int) ($request->queryString('limit', '3') ?? '3');
        $related = $this->products->findRelated($product['id'], $product['categorySlug'], $limit);

        return Response::json([
            'data' => $related,
            'meta' => [
                'productId' => $product['id'],
                'category' => $product['category'],
                'count' => count($related),
            ],
        ]);
    }

    public function categories(): Response
    {
        $categories = $this->products->getCategoriesWithCounts();

        return Response::json([
            'data' => $categories,
            'meta' => [
                'totalCategories' => count($categories),
                'totalProducts' => $this->products->countAll(),
            ],
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $request->json();
        $errors = [];

        $name = trim((string) ($data['name'] ?? ''));
        $price = $data['price'] ?? null;
        $categoryInput = trim((string) ($data['category'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $spec = trim((string) ($data['spec'] ?? ''));
        $image = trim((string) ($data['image'] ?? 'images/hero.jpg'));
        $badge = trim((string) ($data['badge'] ?? 'Новинка'));
        $stock = isset($data['stock']) ? (int) $data['stock'] : 10;
        $rating = isset($data['rating']) ? (float) $data['rating'] : 4.8;

        $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($name === '' || $nameLength < 3) {
            $errors['name'] = 'Назва товару має містити щонайменше 3 символи.';
        }

        if (!is_numeric($price) || (int) $price <= 0) {
            $errors['price'] = 'Ціна має бути додатним числом.';
        }

        if ($categoryInput === '') {
            $errors['category'] = 'Вкажіть категорію (назву або slug).';
        }

        if ($description === '') {
            $errors['description'] = 'Додайте опис товару або послуги.';
        }

        if ($spec === '') {
            $errors['spec'] = 'Вкажіть характеристики (spec).';
        }

        if ($stock < 0) {
            $errors['stock'] = 'Кількість на складі не може бути від’ємною.';
        }

        if ($rating < 0 || $rating > 5) {
            $errors['rating'] = 'Рейтинг має бути в діапазоні від 0 до 5.';
        }

        $categoryId = null;
        if ($categoryInput !== '') {
            $categoryId = $this->products->findCategoryId($categoryInput);
            if ($categoryId === null) {
                $errors['category'] = 'Категорію не знайдено в базі даних.';
            }
        }

        if ($errors !== []) {
            return Response::error('Помилка валідації даних товару.', 422, $errors);
        }

        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = 'item-' . bin2hex(random_bytes(4));
        }

        $sku = trim((string) ($data['sku'] ?? ''));
        if ($sku === '') {
            $sku = 'KS-NEW-' . strtoupper(bin2hex(random_bytes(2)));
        }

        try {
            $created = $this->products->insert([
                'slug' => $slug,
                'sku' => $sku,
                'name' => $name,
                'price' => (int) $price,
                'category_id' => $categoryId,
                'image' => $image !== '' ? $image : 'images/hero.jpg',
                'badge' => $badge,
                'description' => $description,
                'spec' => $spec,
                'stock' => $stock,
                'rating' => round($rating, 1),
            ]);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE')) {
                return Response::error('Товар із таким slug або SKU вже існує.', 409);
            }
            throw $exception;
        }

        return Response::json([
            'data' => $created,
            'message' => 'Товар успішно додано до каталогу SQLite.',
        ], 201);
    }
}
