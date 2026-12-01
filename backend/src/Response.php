<?php

declare(strict_types=1);

final class Response
{
    public static function applyCorsHeaders(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
    }

    public static function json(array $payload, int $status = 200): never
    {
        self::applyCorsHeaders();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );
        exit;
    }

    public static function error(string $message, int $status = 400, array $details = []): never
    {
        $error = [
            'message' => $message,
            'status' => $status,
        ];

        if ($details !== []) {
            $error['details'] = $details;
        }

        self::json(['error' => $error], $status);
    }

    public static function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            self::error('Некоректний JSON у тілі запиту.', 400);
        }

        if (!is_array($decoded)) {
            self::error('Тіло запиту має бути JSON-об’єктом.', 400);
        }

        return $decoded;
    }
}
