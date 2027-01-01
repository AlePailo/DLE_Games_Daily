<?php declare(strict_types = 1);

namespace App\Model\Repository;

use PDO;

class FriendshipRepository implements IFriendshipRepository {
    public function __construct(
        private PDO $pdo
    ) {}

    public function lockUsers(int $a, int $b): void {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE id IN (:a, :b) FOR UPDATE");
        $stmt->execute(['a' => $a, 'b' => $b]);
    }

    public function findBetween(int $a, int $b): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM friendships
            WHERE (sender_id = :a1 AND receiver_id = :b1) OR (sender_id = :b2 AND receiver_id = :a2)");
        $stmt->execute(['a1' => $a, 'b1' => $b, 'a2' => $a, 'b2' => $b]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null; 
    }

    public function create(int $senderId, int $receiverId) : void {
        $stmt = $this->pdo->prepare("INSERT INTO friendships (sender_id, receiver_id) VALUES (:s_id, :r_id)");
        $stmt->execute(['s_id' => $senderId, 'r_id' => $receiverId]);
    }

    public function accept(int $senderId, int $receiverId): bool {
        $stmt = $this->pdo->prepare("UPDATE friendships SET status = 'accepted'
            WHERE sender_id = :s_id AND receiver_id = :r_id AND status = 'pending'");
        $stmt->execute(['s_id' => $senderId, 'r_id' => $receiverId]);
        return $stmt->rowCount() === 1;
    }

    public function deleteBetween(int $a, int $b): void {
        $stmt = $this->pdo->prepare("DELETE FROM friendships
            WHERE (sender_id = :a1 AND receiver_id = :b1) OR (sender_id = :b2 AND receiver_id = :a2)");
        $stmt->execute(['a1' => $a, 'b1' => $b, 'a2' => $a, 'b2' => $b]);
    }

    public function findFriends(int $userId): array {
        return $this->findUsers("u.id = IF(f.sender_id = :me1, f.receiver_id, f.sender_id)
            WHERE f.status = 'accepted' AND (f.sender_id = :me2 OR f.receiver_id = :me3)",
            ['me1' => $userId, 'me2' => $userId, 'me3' => $userId]
        );
    }

    public function findIncoming(int $userId): array {
        return $this->findUsers("u.id = f.sender_id WHERE f.status = 'pending' AND f.receiver_id = :me", ['me' => $userId]);
    }

    public function findOutgoing(int $userId): array {
        return $this->findUsers("u.id = f.receiver_id WHERE f.status = 'pending' AND f.sender_id = :me", ['me' => $userId]);
    }

    public function searchUsers(int $userId, string $prefix) : array {
        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.username, u.user_icon_url,
                CASE
                    WHEN f.id IS NULL THEN 'none'
                    WHEN f.status = 'accepted' THEN 'friends'
                    WHEN f.status = 'pending' AND f.sender_id = :me1 THEN 'sent'
                    WHEN f.status = 'pending' THEN 'received'
                    ELSE 'unavailable'
                END AS relation
            FROM users u
            LEFT JOIN friendships f
                ON (f.sender_id = :me2 AND f.receiver_id = u.id)
                OR (f.receiver_id = :me3 AND f.sender_id = u.id)
            WHERE u.username LIKE :prefix AND u.id <> :me4 AND u.is_verified = 1
            ORDER BY u.username
            LIMIT 10"
        );
        $stmt->execute([
            'me1' => $userId, 'me2' => $userId, 'me3' => $userId, 'me4' => $userId,
            'prefix' => addcslashes($prefix, '%_\\') . '%'
        ]);
        return $stmt->fetchAll();
    }


    private function findUsers(string $condition, array $params) : array {
        $stmt = $this->pdo->prepare("SELECT u.id, u.username, u.user_icon_url FROM friendships f
            JOIN users u ON $condition ORDER BY u.username");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}