<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\PromoRepository;

/**
 * Шар Controller для замовлень: валідація, перерахунок суми за цінами з БД, виклик Repository.
 */
final class OrderController
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly ProductRepository $products,
        private readonly PromoRepository $promos,
    ) {}

    public function index(Request $request): Response
    {
        $limit = (int) ($request->queryString('limit', '20') ?? '20');
        $list = $this->orders->findRecent($limit);

        return Response::json([
            'data' => $list,
            'meta' => [
                'total' => $this->orders->countAll(),
                'returned' => count($list),
            ],
        ]);
    }

    public function store(Request $request): Response
    {
        $payload = $request->json();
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

        if (!array_key_exists($deliveryMethod, OrderRepository::DELIVERY_LABELS)) {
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
            return Response::error('Перевірте правильність заповнення форми замовлення.', 422, $errors);
        }

        // Ціни завжди беремо з бази даних, ігноруючи будь-які ціни/суми з клієнта.
        $resolvedItems = [];
        $subtotal = 0;
        $totalCount = 0;

        foreach ($itemsInput as $index => $item) {
            if (!is_array($item)) {
                return Response::error("Некоректний формат позиції #{$index} у кошику.", 422);
            }

            $rawId = $item['id'] ?? $item['slug'] ?? null;
            $qty = isset($item['quantity']) ? (int) $item['quantity'] : 0;

            if ($rawId === null || $qty <= 0 || $qty > 99) {
                return Response::error('Некоректний ідентифікатор або кількість товару в замовленні.', 422);
            }

            $product = $this->products->findOne((string) $rawId);
            if ($product === null) {
                return Response::error("Товар «{$rawId}» не знайдено в каталозі бази даних.", 422);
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
            $promo = $this->promos->findActiveByCode($promoCodeInput);
            if ($promo === null) {
                return Response::error("Промокод «{$promoCodeInput}» недійсний.", 422, [
                    'promoCode' => 'Промокод не знайдено або він неактивний.',
                ]);
            }
            $appliedPromo = $promo['code'];
            $discountPercent = $promo['discountPercent'];
        }

        $discountAmount = (int) round($subtotal * ($discountPercent / 100));
        $finalTotal = max(0, $subtotal - $discountAmount);

        $order = $this->orders->insertWithItems(
            [
                'fullName' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'deliveryMethod' => $deliveryMethod,
                'address' => $deliveryMethod === 'pickup' ? '' : $address,
                'comment' => $comment,
                'promoCode' => $appliedPromo,
                'totalCount' => $totalCount,
                'subtotal' => $subtotal,
                'discountAmount' => $discountAmount,
                'finalTotal' => $finalTotal,
            ],
            $resolvedItems
        );

        return Response::json([
            'data' => $order,
            'message' => "Замовлення {$order['orderNumber']} успішно збережено у базі даних.",
        ], 201);
    }
}
