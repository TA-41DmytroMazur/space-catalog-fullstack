<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/**
 * Шар Repository: увесь SQL для промокодів лише тут (жодного HTTP).
 */
final class PromoRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findActiveByCode(string $code): ?array
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, code, discount_percent, description
             FROM promo_codes
             WHERE UPPER(code) = :code AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute([':code' => $normalized]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'discountPercent' => (int) $row['discount_percent'],
            'discountRate' => ((int) $row['discount_percent']) / 100,
            'description' => (string) $row['description'],
        ];
    }

    public function listActive(): array
    {
        $rows = $this->pdo->query(
            'SELECT code, discount_percent, description
             FROM promo_codes
             WHERE is_active = 1
             ORDER BY discount_percent ASC'
        )->fetchAll();

        return array_map(
            static fn(array $row): array => [
                'code' => (string) $row['code'],
                'discountPercent' => (int) $row['discount_percent'],
                'description' => (string) $row['description'],
            ],
            $rows
        );
    }
}
