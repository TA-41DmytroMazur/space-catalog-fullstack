<?php

declare(strict_types=1);

final class ProductRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findAll(?string $category = null, ?string $search = null, string $sort = 'default'): array
    {
        $conditions = [];
        $params = [];

        $normalizedCategory = trim((string) $category);
        if (
            $normalizedCategory !== '' &&
            $normalizedCategory !== 'Усі' &&
            strtolower($normalizedCategory) !== 'all'
        ) {
            $conditions[] = '(c.name = :category_name OR c.slug = :category_slug)';
            $params[':category_name'] = $normalizedCategory;
            $params[':category_slug'] = $normalizedCategory;
        }

        $normalizedSearch = trim((string) $search);
        if ($normalizedSearch !== '') {
            $needle = '%' . (function_exists('mb_strtolower')
                ? mb_strtolower($normalizedSearch, 'UTF-8')
                : strtolower($normalizedSearch)) . '%';
            $conditions[] = '(MB_LOWER(p.name) LIKE :search_name OR MB_LOWER(p.description) LIKE :search_desc OR MB_LOWER(p.sku) LIKE :search_sku)';
            $params[':search_name'] = $needle;
            $params[':search_desc'] = $needle;
            $params[':search_sku'] = $needle;
        }

        $orderSql = match ($sort) {
            'price-asc', 'price_asc' => 'p.price ASC, p.id ASC',
            'price-desc', 'price_desc' => 'p.price DESC, p.id ASC',
            'rating-desc', 'rating_desc' => 'p.rating DESC, p.price ASC',
            'name-asc', 'name_asc' => 'p.name ASC',
            default => 'p.id ASC',
        };

        $sql = 'SELECT
                    p.id,
                    p.slug,
                    p.sku,
                    p.name,
                    p.price,
                    c.name AS category,
                    c.slug AS category_slug,
                    p.image,
                    p.badge,
                    p.description,
                    p.spec,
                    p.stock,
                    p.rating,
                    p.created_at
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY ' . $orderSql;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'normalizeRow'], $stmt->fetchAll());
    }

    public function findOne(string $identifier): ?array
    {
        $isNumeric = ctype_digit($identifier);
        $sql = 'SELECT
                    p.id,
                    p.slug,
                    p.sku,
                    p.name,
                    p.price,
                    c.name AS category,
                    c.slug AS category_slug,
                    p.image,
                    p.badge,
                    p.description,
                    p.spec,
                    p.stock,
                    p.rating,
                    p.created_at
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE ' . ($isNumeric ? 'p.id = :identifier' : 'p.slug = :identifier') . '
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':identifier' => $isNumeric ? (int) $identifier : $identifier,
        ]);

        $row = $stmt->fetch();
        return $row ? $this->normalizeRow($row) : null;
    }

    public function getCategoriesWithCounts(): array
    {
        $sql = 'SELECT
                    c.id,
                    c.slug,
                    c.name,
                    c.description,
                    COUNT(p.id) AS count
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.id ASC';

        $rows = $this->pdo->query($sql)->fetchAll();

        return array_map(
            static fn(array $row): array => [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'name' => (string) $row['name'],
                'description' => (string) $row['description'],
                'count' => (int) $row['count'],
            ],
            $rows
        );
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    }

    public function create(array $data): array
    {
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
            $stmt = $this->pdo->prepare('SELECT id FROM categories WHERE name = :val OR slug = :val LIMIT 1');
            $stmt->execute([':val' => $categoryInput]);
            $found = $stmt->fetchColumn();
            if ($found === false) {
                $errors['category'] = 'Категорію не знайдено в базі даних.';
            } else {
                $categoryId = (int) $found;
            }
        }

        if ($errors !== []) {
            Response::error('Помилка валідації даних товару.', 422, $errors);
        }

        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = 'item-' . bin2hex(random_bytes(4));
        }

        $sku = trim((string) ($data['sku'] ?? ''));
        if ($sku === '') {
            $sku = 'KS-NEW-' . strtoupper(bin2hex(random_bytes(2)));
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO products (slug, sku, name, price, category_id, image, badge, description, spec, stock, rating)
             VALUES (:slug, :sku, :name, :price, :category_id, :image, :badge, :description, :spec, :stock, :rating)'
        );

        try {
            $insert->execute([
                ':slug' => $slug,
                ':sku' => $sku,
                ':name' => $name,
                ':price' => (int) $price,
                ':category_id' => $categoryId,
                ':image' => $image !== '' ? $image : 'images/hero.jpg',
                ':badge' => $badge,
                ':description' => $description,
                ':spec' => $spec,
                ':stock' => $stock,
                ':rating' => round($rating, 1),
            ]);
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE')) {
                Response::error('Товар із таким slug або SKU вже існує.', 409);
            }
            throw $e;
        }

        $created = $this->findOne((string) $this->pdo->lastInsertId());
        if ($created === null) {
            throw new RuntimeException('Не вдалося зчитати створений товар.');
        }

        return $created;
    }

    private function normalizeRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'sku' => (string) $row['sku'],
            'name' => (string) $row['name'],
            'price' => (int) $row['price'],
            'category' => (string) $row['category'],
            'categorySlug' => (string) $row['category_slug'],
            'image' => (string) $row['image'],
            'badge' => (string) $row['badge'],
            'description' => (string) $row['description'],
            'spec' => (string) $row['spec'],
            'stock' => (int) $row['stock'],
            'rating' => round((float) $row['rating'], 1),
            'createdAt' => (string) $row['created_at'],
        ];
    }
}
