<?php

declare(strict_types=1);

namespace App\Http;

use InvalidArgumentException;
use JsonException;

final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $params
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public array $params = [],
        private readonly ?string $rawBody = null,
    ) {}

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($rawPath, $scriptDir)) {
            $rawPath = substr($rawPath, strlen($scriptDir)) ?: '/';
        }

        $path = '/' . trim($rawPath, '/');
        if ($path === '//') {
            $path = '/';
        }

        $body = file_get_contents('php://input');

        return new self(
            method: $method,
            path: $path,
            query: $_GET,
            params: [],
            rawBody: $body === false ? '' : $body,
        );
    }

    public function queryString(string $key, ?string $default = null): ?string
    {
        if (!array_key_exists($key, $this->query)) {
            return $default;
        }
        return (string) $this->query[$key];
    }

    /**
     * @return array<string, mixed>
     */
    public function json(): array
    {
        $raw = trim((string) $this->rawBody);
        if ($raw === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Некоректний JSON у тілі запиту.');
        }

        if (!is_array($decoded)) {
            throw new InvalidArgumentException('Тіло запиту має бути JSON-об’єктом.');
        }

        return $decoded;
    }
}
