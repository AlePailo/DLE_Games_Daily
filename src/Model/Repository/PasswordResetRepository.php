<?php declare(strict_types = 1);

namespace App\Model\Repository;

class PasswordResetRepository implements IPasswordResetRepository {
    public function __construct(
        private \PDO $pdo
    ) {}

    public function upsert(int $userId, string $tokenHash, \DateTimeImmutable $expiresAt) : void {
        $stmt = $this->pdo->prepare("
            INSERT INTO password_resets (user_id, token_hash, expires_at)
            VALUES (:user_id, :token_hash, :expires_at)
            ON DUPLICATE KEY UPDATE
                token_hash = :new_token_hash,
                expires_at = :new_expires_at,
                created_at = NOW()
        ");

        $expires = $expiresAt->format('Y-m-d H:i:s');

        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expires,
            'new_token_hash' => $tokenHash,
            'new_expires_at' => $expires
        ]);
    }

    public function findValidUserId(string $tokenHash, bool $forUpdate = false) : ?int {
        $sql = "SELECT user_id FROM password_resets WHERE token_hash = :token_hash AND expires_at > NOW()";
        $stmt = $this->pdo->prepare($forUpdate ? $sql . ' FOR UPDATE' : $sql);
        $stmt->execute(['token_hash' => $tokenHash]);
        $res = $stmt->fetchColumn();

        return $res !== false ? (int)$res : null;
    }

    public function findLastRequestedAt(int $userId) : ?\DateTimeImmutable {
        $stmt = $this->pdo->prepare("SELECT created_at FROM password_resets WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        $res = $stmt->fetchColumn();

        return $res !== false ? new \DateTimeImmutable($res) : null;
    }

    public function delete(int $userId) : void {
        $stmt = $this->pdo->prepare("DELETE FROM password_resets WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
    }
}