<?php

declare(strict_types=1);

final class OrderRepository
{
    private const ALLOWED_DELIVERY_METHODS = [
        'nova-poshta' => 'Нова Пошта',
        'ukrposhta' => 'Укрпошта',
        'pickup' => 'Самовивіз (Київ, обсерваторія «КосмоСвіт»)',
    ];

    public function __construct(
        private readonly PDO $pdo,
        private readonly PromoRepository $promoRepository,
    ) {}

    public function create(array $payload): array
    {
        $errors = [];

        $fullName = trim((string) ($payload['fullName'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $deliveryMethod = trim((string) ($payload['deliveryMethod'] ?? 'nova-poshta'));
        $address = trim((string) ($payload['address'] ?? ''));
        $comment = trim((string) ($payload['comment'] ?? ''));
        $promoCodeInput = strtoupper(trim((string) ($payload['promoCode'] ?? '')));
        $itemsInput = $payload['items'] ?? [];

        $nameLength = function_exists('mb_strlen') ? mb_strlen($fullName, 'UTF-8') : strlen($fullName);
        if ($fullName === '' || $nameLength < 2) {
            $errors['fullName'] = "Ім'я та прізвище мають містити щонайменше 2 символи.";
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Вкажіть коректну електронну пошту.';
        }

        $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 12) {
            $errors['phone'] = 'Номер телефону має містити від 10 до 12 цифр.';
        }

        if (!array_key_exists($deliveryMethod, self::ALLOWED_DELIVERY_METHODS)) {
            $errors['deliveryMethod'] = 'Оберіть коректний спосіб доставки.';
        }

        $addressLength = function_exists('mb_strlen') ? mb_strlen($address, 'UTF-8') : strlen($address);
        if ($deliveryMethod !== 'pickup' && $addressLength < 5) {
            $errors['address'] = 'Вкажіть місто та відділення або адресу доставки (мінімум 5 символів).';
        }

        if (!is_array($itemsInput) || $itemsInput === []) {
            $errors['items'] = 'Кошик порожній — додайте хоча б один товар.';
        }

        if ($errors !== []) {
            Response::error('Перевірте правильність заповнення форми замовлення.', 422, $errors);
        }

        // Перевіряємо реальні ціни й наявність товарів у SQLite (сервер не довіряє цінам клієнта).
        $findProduct = $this->pdo->prepare(
            'SELECT id, slug, name, price, stock FROM products WHERE id = :id OR slug = :slug LIMIT 1'
        );

        $resolvedItems = [];
        $subtotal = 0;
        $totalCount = 0;

        foreach ($itemsInput as $index => $item) {
            if (!is_array($item)) {
                Response::error("Некоректний формат позиції #$index у кошику.", 422);
            }

            $rawId = $item['id'] ?? $item['slug'] ?? null;
            $qty = isset($item['quantity']) ? (int) $item['quantity'] : 0;

            if ($rawId === null || $qty <= 0 || $qty > 99) {
                Response::error('Некоректний ідентифікатор або кількість товару в замовленні.', 422);
            }

            $findProduct->execute([
                ':id' => is_numeric($rawId) ? (int) $rawId : -1,
                ':slug' => (string) $rawId,
            ]);
            $product = $findProduct->fetch();

            if (!$product) {
                Response::error("Товар «{$rawId}» не знайдено в каталозі бази даних.", 422);
            }

            $unitPrice = (int) $product['price'];
            $lineTotal = $unitPrice * $qty;

            $resolvedItems[] = [
                'product_id' => (int) $product['id'],
                'product_slug' => (string) $product['slug'],
                'product_name' => (string) $product['name'],
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'line_total' => $lineTotal,
            ];

            $subtotal += $lineTotal;
            $totalCount += $qty;
        }

        $appliedPromo = '';
        $discountPercent = 0;
        if ($promoCodeInput !== '') {
            $promo = $this->promoRepository->findActiveByCode($promoCodeInput);
            if ($promo === null) {
                Response::error("Промокод «{$promoCodeInput}» недійсний.", 422, [
                    'promoCode' => 'Промокод не знайдено або він неактивний.',
                ]);
            }
            $appliedPromo = $promo['code'];
            $discountPercent = $promo['discountPercent'];
        }

        $discountAmount = (int) round($subtotal * ($discountPercent / 100));
        $finalTotal = max(0, $subtotal - $discountAmount);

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
                ':full_name' => $fullName,
                ':email' => $email,
                ':phone' => $phone,
                ':delivery_method' => $deliveryMethod,
                ':address' => $deliveryMethod === 'pickup' ? '' : $address,
                ':comment' => $comment,
                ':promo_code' => $appliedPromo,
                ':subtotal' => $subtotal,
                ':discount_amount' => $discountAmount,
                ':final_total' => $finalTotal,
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

            foreach ($resolvedItems as $resolved) {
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
            'fullName' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'deliveryMethod' => $deliveryMethod,
            'deliveryLabel' => self::ALLOWED_DELIVERY_METHODS[$deliveryMethod],
            'address' => $deliveryMethod === 'pickup' ? '' : $address,
            'comment' => $comment,
            'promoCode' => $appliedPromo,
            'totalCount' => $totalCount,
            'subtotal' => $subtotal,
            'discountAmount' => $discountAmount,
            'finalTotal' => $finalTotal,
            'status' => 'confirmed',
            'items' => $resolvedItems,
            'createdAt' => gmdate('Y-m-d H:i:s'),
        ];
    }

    public function findRecent(int $limit = 20): array
    {
        $safeLimit = max(1, min(100, $limit));
        $stmt = $this->pdo->prepare(
            'SELECT * FROM orders ORDER BY id DESC LIMIT :limit'
        );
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
                'deliveryLabel' => self::ALLOWED_DELIVERY_METHODS[$deliveryMethod] ?? $deliveryMethod,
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
}
