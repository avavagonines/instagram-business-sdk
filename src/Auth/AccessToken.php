<?php

declare(strict_types=1);

namespace Instagram\SDK\Auth;

use DateTimeImmutable;

readonly class AccessToken
{
    public function __construct(
        public string $token,
        public ?DateTimeImmutable $expiresAt = null,
        public array $scopes = []
    ) {}

    public function isValid(): bool
    {
        if ($this->expiresAt === null) {
            return true; 
        }

        return $this->expiresAt > new DateTimeImmutable();
    }

    public function shouldRefresh(int $bufferHours = 24): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }

        $buffer = new \DateInterval("PT{$bufferHours}H");
        return $this->expiresAt->sub($buffer) <= new DateTimeImmutable();
    }
}