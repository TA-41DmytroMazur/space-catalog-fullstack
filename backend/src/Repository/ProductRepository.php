<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use RuntimeException;

/**
 * Шар Repository: увесь SQL для товарів і категорій лише тут (жодного HTTP).
 */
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
                    p.category_id,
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
                    p.category_id,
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

    /**
     * Повертає до $limit схожих товарів тієї ж категорії (без самого товару).
     */
    public function findRelated(int $productId, string $categorySlug, int $limit = 3): array
    {
        $safeLimit = max(1, min(10, $limit));
        $sql = 'SELECT
                    p.id,
                    p.slug,
                    p.sku,
                    p.name,
                    p.price,
                    p.category_id,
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
                WHERE c.slug = :category_slug AND p.id != :product_id
                ORDER BY p.rating DESC, p.id ASC
                LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':category_slug', $categorySlug, PDO::PARAM_STR);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([$this, 'normalizeRow'], $stmt->fetchAll());
    }

    public function findCategoryId(string $nameOrSlug): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM categories WHERE name = :name OR slug = :slug LIMIT 1'
        );
        $stmt->execute([
            ':name' => $nameOrSlug,
            ':slug' => $nameOrSlug,
        ]);
        $found = $stmt->fetchColumn();

        return $found === false ? null : (int) $found;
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

    /**
     * @param array<string, mixed> $record
     */
    public function insert(array $record): array
    {
        $insert = $this->pdo->prepare(
            'INSERT INTO products (slug, sku, name, price, category_id, image, badge, description, spec, stock, rating)
             VALUES (:slug, :sku, :name, :price, :category_id, :image, :badge, :description, :spec, :stock, :rating)'
        );

        $insert->execute([
            ':slug' => $record['slug'],
            ':sku' => $record['sku'],
            ':name' => $record['name'],
            ':price' => $record['price'],
            ':category_id' => $record['category_id'],
            ':image' => $record['image'],
            ':badge' => $record['badge'],
            ':description' => $record['description'],
            ':spec' => $record['spec'],
            ':stock' => $record['stock'],
            ':rating' => $record['rating'],
        ]);

        $created = $this->findOne((string) $this->pdo->lastInsertId());
        if ($created === null) {
            throw new RuntimeException('Не вдалося зчитати створений товар.');
        }

        return $created;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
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
