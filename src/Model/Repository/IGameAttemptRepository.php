<?php declare(strict_types = 1);

namespace App\Model\Repository;

interface IGameAttemptRepository {
    public function findAllGuessedCharactersBySession(int $gameSessionId) : array;

    public function findAllBySessionId(int $sessionId): array;

    public function createWithResults(int $sessionId, int $guessedCharacterId, int $attemptNumber, array $resultsWithIds) : void;
}