<?php declare(strict_types = 1);

namespace App\Model\Repository;

use App\Model\Entity\GameSession;

class GameSessionRepository implements IGameSessionRepository {
    public function __construct(
        private \PDO $pdo
    ) {}

    public function findById(int $id) : ?GameSession {
        $stmt = $this->pdo->prepare("SELECT * FROM game_sessions WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $res = $stmt->fetch();

        return $res ? $this->mapGameSession($res) : null;
    }

    public function findByUserAndChallenge(int $userId, int $challengeId): ?GameSession
    {
        $stmt = $this->pdo->prepare("SELECT * FROM game_sessions WHERE user_id = :user_id AND challenge_id = :challenge_id");
        $stmt->execute(['user_id' => $userId, 'challenge_id' => $challengeId]);
        $res = $stmt->fetch();

        return $res ? $this->mapGameSession($res) : null;
    }

    public function findByGuestTokenAndChallenge(string $guestToken, int $challengeId): ?GameSession
    {
        $stmt = $this->pdo->prepare("SELECT * FROM game_sessions WHERE guest_token = :guest_token AND challenge_id = :challenge_id");
        $stmt->execute(['guest_token' => $guestToken, 'challenge_id' => $challengeId]);
        $res = $stmt->fetch();

        return $res ? $this->mapGameSession($res) : null;
    }

    public function createIfMissing(?int $userId, ?string $guestToken, int $challengeId) : int {
        $stmt = $this->pdo->prepare("INSERT INTO game_sessions(user_id, guest_token, challenge_id)
            VALUES (:user_id, :guest_token, :challenge_id)
            ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)");
        $stmt->execute(['user_id' => $userId, 'guest_token' => $guestToken, 'challenge_id' => $challengeId]);

        return (int)$this->pdo->lastInsertId();
    }

    // Used to lock a record inside a transaction, serializes requests on the same session.
    public function findByIdForUpdate(int $id) : GameSession {
        $stmt = $this->pdo->prepare("SELECT * FROM game_sessions WHERE id = :id FOR UPDATE");
        $stmt->execute(['id' => $id]);

        return $this->mapGameSession($stmt->fetch());
    }


    public function updateSessionState(int $id, bool $solved) : void
    {
        if($solved) {
            $stmt = $this->pdo->prepare("UPDATE game_sessions SET attempts_count = attempts_count + 1, solved = 1, completed_at = NOW() WHERE id = :id");
        } else {
            $stmt = $this->pdo->prepare("UPDATE game_sessions SET attempts_count = attempts_count + 1 WHERE id = :id");
        }
        $stmt->execute(['id' => $id]);
    }

    public function markAsCompleted(int $id) : void {
        $stmt = $this->pdo->prepare("UPDATE game_sessions SET completed_at = NOW() WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function findMigratable(string $guestToken, int $userId, \DateTimeImmutable $today) : array {
        $stmt = $this->pdo->prepare("SELECT gs.id, gs.challenge_id, gs.attempts_count, gs.solved, gs.completed_at IS NOT NULL AS is_completed, dc.franchise_id, dc.challenge_date
            FROM game_sessions gs INNER JOIN daily_challenges dc ON gs.challenge_id = dc.id
            WHERE gs.guest_token = :guest_token
                AND dc.challenge_date = :today
                AND NOT EXISTS (
                    SELECT 1 FROM game_sessions mine
                    WHERE mine.user_id = :user_id AND mine.challenge_id = gs.challenge_id
                )
            ORDER BY gs.id
            FOR UPDATE OF gs");
        $stmt->execute([
            'guest_token' => $guestToken,
            'today' => $today->format('Y-m-d'),
            'user_id' => $userId
        ]);

        return $stmt->fetchAll();
    }

    public function assignToUser(array $sessionIds, int $userId) : void {
        if($sessionIds === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($sessionIds), '?'));
        $stmt = $this->pdo->prepare("UPDATE game_sessions SET user_id = ?, guest_token = NULL WHERE id IN ($placeholders)");
        $stmt->execute([$userId, ...$sessionIds]);
    }



    private function mapGameSession(array $row) : GameSession {
        return new GameSession(
            id: (int)$row['id'],
            userId: $row['user_id'] !== null ? (int)$row['user_id'] : null,
            guestToken: $row['guest_token'],
            challengeId: (int)$row['challenge_id'],
            attemptsCount: (int)$row['attempts_count'],
            solved: (bool)$row['solved'],
            completed_at: $row['completed_at'] ? new \DateTimeImmutable($row['completed_at']) : null,
            created_at: new \DateTimeImmutable($row['created_at'])
        );
    }
}