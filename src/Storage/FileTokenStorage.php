<?php

declare(strict_types=1);

use Instagram\SDK\Storage;

use DateTimeImmutable;
use Instagram\SDK\Auth\AccessToken;
use Instagram\SDK\Contracts\TokenStorageInterface;

class FileTokenStorage implements TokenStorageInterface
{
    public function __construct(
        private readonly string $filePath = 'instagram_token.json' 
    ) {}

    public function save(AccessToken $token): void
    {
        $data = [
            'access_token' => $token->token,
            'expires_at' => $token->expiresAt?->getTimestamp()
        ];

        file_put_contents($this->filePath, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function retrieve(): ?AccessToken
    {
        if(!file_exists($this->filePath))
        {
            return null;
        }

        $content = file_get_contents($this->filePath);
        $data = json_decode($content, true);

        if(!isset($data['access_token']))
        {
            return null;
        }

        $expiresAt = isset($data['expires_at']) ? (new DateTimeImmutable())->setTimestamp($data['expires_at']) : null;
        
        return new AccessToken(
            token: $data['access_token'],
            expiresAt: $expiresAt
        );
    }


    public function delete(): void
    {
        if(file_exists($filePath))
        {
            unlink($this->filePath);
        }
    }
}