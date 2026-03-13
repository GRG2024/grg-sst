<?php

namespace App\DTOs;

class DispatchResult
{
    public function __construct(
        public readonly string $status, // 'sent' or 'failed'
        public readonly ?int $statusCode = null,
        public readonly ?string $body = null,
    ) {}

    public static function success(int $statusCode, ?string $body = null): self
    {
        return new self('sent', $statusCode, $body);
    }

    public static function failure(int $statusCode, ?string $body = null): self
    {
        return new self('failed', $statusCode, $body);
    }
}
