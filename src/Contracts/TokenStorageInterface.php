<?php

declare(strict_types=1);

namespace Instagram\SDK\Contracts;

use Instagram\SDK\Auth\AccessToken;

interface TokenStorageInterface
{
    public function save(AccessToken $token): void;
    public function retrieve(): ?AccessToken;
    public function delete(): void;
}