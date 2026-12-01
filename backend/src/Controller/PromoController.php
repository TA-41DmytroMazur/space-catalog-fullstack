<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\PromoRepository;

final class PromoController
{
    public function __construct(private readonly PromoRepository $promos) {}

    public function index(): Response
    {
        return Response::json([
            'data' => $this->promos->listActive(),
        ]);
    }

    public function validate(Request $request): Response
    {
        $body = $request->json();
        $code = strtoupper(trim((string) ($body['code'] ?? '')));

        if ($code === '') {
            return Response::error('Введіть промокод (наприклад, COSMOS10).', 422);
        }

        $promo = $this->promos->findActiveByCode($code);
        if ($promo === null) {
            return Response::error(
                "Промокод «{$code}» не знайдено. Спробуйте COSMOS10, ASTRO15 або MARS20.",
                404
            );
        }

        return Response::json([
            'data' => $promo,
            'message' => "Промокод {$promo['code']} активовано: знижка {$promo['discountPercent']}%!",
        ]);
    }
}
