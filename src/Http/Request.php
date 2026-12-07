<?php

declare(strict_types=1);

namespace Bookshelf\Http;

final class Request
{
    /**
     * @param array<string, string> $query
     * @param array<string, mixed>|null $body decoded JSON body
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly ?array $body = null,
    ) {
    }

    public static function fromGlobals(): self
    {
        $raw = file_get_contents('php://input') ?: '';
        $body = $raw === '' ? null : json_decode($raw, true);
        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
            array_map('strval', $_GET),
            is_array($body) ? $body : null,
        );
    }
}
