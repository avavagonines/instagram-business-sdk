<?php

declare(strict_types=1);

namespace Instagram\SDK\Storage;

use DateTimeImmutable;
use PDO;
use Instagram\SDK\Auth\AccessToken;
use Instagram\SDK\Contracts\TokenStorageInterface;

class PdoTokenStorage implements TokenStorageInterface
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $accountKey = 'default_account'
    ) {}


    public function setupTable(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS instagram_tokens (
                account_key VARCHAR(64) PRIMARY KEY,
                access_token TEXT NOT NULL,
                expires_at INT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ";

        $this->pdo->exec($sql);
    }

    

    public function save(AccessToken $token): void
    {
        $sql = "INSERT INTO instagram_tokens (account_key, access_token, expires_at)
        VALUES (:key, :token, :expires)
        ON DUPLICATE KEY UPDATE access_token = :token, expires_at = :expires";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
           ':key' => $this->accountKey,
           ':token' => $token->token,
           ':expires' => $token->expiresAt?->getTimestamp() 
        ]);
    }

    public function retrieve(): ?AccessToken
    {
        $sql = "SELECT access_token, expires_at FROM instagram_tokens WHERE account_key = :key LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':key' => $this->accountKey]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$row)
        {
            return null;
        }

        $expiresAt = $row['expires_at'] ? (new DateTimeImmutable())->setTimestamp($row['expires_at']) : null; 

        return new AccessToken(
            token: $row['access_token'],
            expiresAt: $expiresAT
        );
    }

    public function delete(): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM instagram_tokens WHERE account_key = :key");
        $stmt->execute([':key' => $this->accountKey]);
    }
}