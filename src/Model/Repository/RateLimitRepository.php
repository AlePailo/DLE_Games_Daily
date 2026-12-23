<?php declare(strict_types = 1);

namespace App\Model\Repository;

class RateLimitRepository implements IRateLimitRepository {
    public function __construct(private \PDO $pdo) {}

    public function status(string $keyHash, \DateTimeImmutable $since) : array {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) AS hits, MIN(created_at) AS oldest
            FROM rate_limit_hits
            WHERE key_hash = :key_hash AND created_at > :since");
        $stmt->execute(['key_hash' => $keyHash, 'since' => $since->format('Y-m-d H:i:s')]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return [
            'count' => (int)$row['hits'],
            'oldest' => $row['oldest'] !== null ? new \DateTimeImmutable($row['oldest']) : null
        ];
    }

    public function record(string $keyHash, \DateTimeImmutable $at) : void {
        $stmt = $this->pdo->prepare("INSERT INTO rate_limit_hits(key_hash, created_at) VALUES(:key_hash, :created_at)");
        $stmt->execute(['key_hash' => $keyHash, 'created_at' => $at->format('Y-m-d H:i:s')]);
    }

    public function clear(string $keyhash) : void {
        $stmt = $this->pdo->prepare("DELETE FROM rate_limit_hits WHERE key_hash = :key_hash");
        $stmt->execute(['key_hash' => $keyhash]);
    }

    public function purgeOlderThan(\DateTimeImmutable $before) : void {
        $stmt = $this->pdo->prepare("DELETE FROM rate_limit_hits WHERE created_at < :before");
        $stmt->execute(['before' => $before->format('Y-m-d H:i:s')]);
    }
}