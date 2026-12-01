<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Єдиний клас у проєкті, який викликає header(), http_response_code() та echo.
 */
final class Response
{
    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, string> $headers
     */
    private function __construct(
        private readonly int $status,
        private readonly ?array $payload = null,
        private readonly array $headers = [],
    ) {}

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     */
    public static function json(array $payload, int $status = 200, array $headers = []): self
    {
        return new self($status, $payload, $headers);
    }

    /**
     * @param array<string, mixed> $details
     */
    public static function error(string $message, int $status = 400, array $details = []): self
    {
        $error = [
            'message' => $message,
            'status' => $status,
        ];

        if ($details !== []) {
            $error['details'] = $details;
        }

        return new self($status, ['error' => $error]);
    }

    /**
     * @param list<string> $allowedMethods
     */
    public static function methodNotAllowed(array $allowedMethods): self
    {
        $allowHeader = implode(', ', array_unique([...$allowedMethods, 'OPTIONS']));

        return new self(
            405,
            [
                'error' => [
                    'message' => 'Метод HTTP не підтримується для цього маршруту.',
                    'status' => 405,
                    'allowed' => array_values(array_unique($allowedMethods)),
                ],
            ],
            ['Allow' => $allowHeader]
        );
    }

    public static function noContent(): self
    {
        return new self(204, null);
    }

    public function send(): void
    {
        $corsOrigin = getenv('CORS_ORIGIN') ?: '*';

        header('Access-Control-Allow-Origin: ' . $corsOrigin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        http_response_code($this->status);

        if ($this->status === 204 || $this->payload === null) {
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode(
            $this->payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );
    }
}
