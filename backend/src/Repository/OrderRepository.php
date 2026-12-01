<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

/**
 * Шар Repository: транзакційне збереження й читання замовлень (жодного HTTP).
 */
final class OrderRepository
{
    public const DELIVERY_LABELS = [
        'nova-poshta' => 'Нова Пошта',
        'ukrposhta' => 'Укрпошта',
        'pickup' => 'Самовивіз (Київ, обсерваторія «КосмоСвіт»)',
    ];

    public function __construct(private readonly PDO $pdo) {}

    /**
     * @param array<string, mixed> $orderData
     * @param list<array<string, mixed>> $items
     * @return array<string, mixed>
     */
    public function insertWithItems(array $orderData, array $items): array
    {
        $this->pdo->beginTransaction();

        try {
            $nextNumber = ((int) $this->pdo->query('SELECT COALESCE(MAX(id), 0) FROM orders')->fetchColumn()) + 1;
            $orderNumber = sprintf('KS-%s-%04d', date('Y'), $nextNumber);

            $insertOrder = $this->pdo->prepare(
                'INSERT INTO orders (
                    order_number, full_name, email, phone, delivery_method, address,
                    comment, promo_code, subtotal, discount_amount, final_total, status
                ) VALUES (
                    :order_number, :full_name, :email, :phone, :delivery_method, :address,
                    :comment, :promo_code, :subtotal, :discount_amount, :final_total, :status
                )'
            );

            $insertOrder->execute([
                ':order_number' => $orderNumber,
                ':full_name' => $orderData['fullName'],
                ':email' => $orderData['email'],
                ':phone' => $orderData['phone'],
                ':delivery_method' => $orderData['deliveryMethod'],
                ':address' => $orderData['address'],
                ':comment' => $orderData['comment'],
                ':promo_code' => $orderData['promoCode'],
                ':subtotal' => $orderData['subtotal'],
                ':discount_amount' => $orderData['discountAmount'],
                ':final_total' => $orderData['finalTotal'],
                ':status' => 'confirmed',
            ]);

            $orderId = (int) $this->pdo->lastInsertId();

            $insertItem = $this->pdo->prepare(
                'INSERT INTO order_items (
                    order_id, product_id, product_slug, product_name, unit_price, quantity, line_total
                ) VALUES (
                    :order_id, :product_id, :product_slug, :product_name, :unit_price, :quantity, :line_total
                )'
            );

            foreach ($items as $resolved) {
                $insertItem->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $resolved['product_id'],
                    ':product_slug' => $resolved['product_slug'],
                    ':product_name' => $resolved['product_name'],
                    ':unit_price' => $resolved['unit_price'],
                    ':quantity' => $resolved['quantity'],
                    ':line_total' => $resolved['line_total'],
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        return [
            'id' => $orderId,
            'orderNumber' => $orderNumber,
            'fullName' => $orderData['fullName'],
            'email' => $orderData['email'],
            'phone' => $orderData['phone'],
            'deliveryMethod' => $orderData['deliveryMethod'],
            'deliveryLabel' => self::DELIVERY_LABELS[$orderData['deliveryMethod']] ?? $orderData['deliveryMethod'],
            'address' => $orderData['address'],
            'comment' => $orderData['comment'],
            'promoCode' => $orderData['promoCode'],
            'totalCount' => $orderData['totalCount'],
            'subtotal' => $orderData['subtotal'],
            'discountAmount' => $orderData['discountAmount'],
            'finalTotal' => $orderData['finalTotal'],
            'status' => 'confirmed',
            'items' => $items,
            'createdAt' => gmdate('Y-m-d H:i:s'),
        ];
    }

    public function findRecent(int $limit = 20): array
    {
        $safeLimit = max(1, min(100, $limit));
        $stmt = $this->pdo->prepare('SELECT * FROM orders ORDER BY id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll();

        $itemsStmt = $this->pdo->prepare(
            'SELECT product_id, product_slug, product_name, unit_price, quantity, line_total
             FROM order_items
             WHERE order_id = :order_id'
        );

        $result = [];
        foreach ($orders as $order) {
            $orderId = (int) $order['id'];
            $itemsStmt->execute([':order_id' => $orderId]);
            $items = array_map(
                static fn(array $row): array => [
                    'productId' => (int) $row['product_id'],
                    'productSlug' => (string) $row['product_slug'],
                    'productName' => (string) $row['product_name'],
                    'unitPrice' => (int) $row['unit_price'],
                    'quantity' => (int) $row['quantity'],
                    'lineTotal' => (int) $row['line_total'],
                ],
                $itemsStmt->fetchAll()
            );

            $deliveryMethod = (string) $order['delivery_method'];
            $result[] = [
                'id' => $orderId,
                'orderNumber' => (string) $order['order_number'],
                'fullName' => (string) $order['full_name'],
                'email' => (string) $order['email'],
                'phone' => (string) $order['phone'],
                'deliveryMethod' => $deliveryMethod,
                'deliveryLabel' => self::DELIVERY_LABELS[$deliveryMethod] ?? $deliveryMethod,
                'address' => (string) $order['address'],
                'promoCode' => (string) $order['promo_code'],
                'subtotal' => (int) $order['subtotal'],
                'discountAmount' => (int) $order['discount_amount'],
                'finalTotal' => (int) $order['final_total'],
                'status' => (string) $order['status'],
                'createdAt' => (string) $order['created_at'],
                'items' => $items,
            ];
        }

        return $result;
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public function getEngineVersion(): string
    {
        return (string) $this->pdo->query('SELECT sqlite_version()')->fetchColumn();
    }
}
