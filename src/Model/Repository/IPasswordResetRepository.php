<?php declare(strict_types = 1);

namespace App\Model\Repository;

interface IPasswordResetRepository {
    public function upsert(int $userId, string $tokenHash, \DateTimeImmutable $expiresAt) : void;
    public function findValidUserId(string $tokenHash, bool $forUpdate = false) : ?int;
    public function findLastRequestedAt(int $userId) : ?\DateTimeImmutable;
    public function delete(int $userId) : void;
}