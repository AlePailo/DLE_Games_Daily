<?php declare(strict_types = 1);

namespace App\Service;

use App\Core\Transaction;
use App\Model\Repository\IGameSessionRepository;
use App\Model\Repository\IUserFranchiseStatsRepository;

class GuestDataMigrationService {
    public function __construct(
        private IGameSessionRepository $gameSessionRepository,
        private IUserFranchiseStatsRepository $statsRepository,
        private Transaction $transaction
    ) {}

    public function migrate(string $guestToken, int $userId) : int {
        $today = new \DateTimeImmutable('today');

        return $this->transaction->run(function() use($guestToken, $userId, $today) {
            $sessions = $this->gameSessionRepository->findMigratable($guestToken, $userId, $today);

            if($sessions === []) {
                return 0;
            }

            $this->gameSessionRepository->assignToUser(array_column($sessions, 'id'), $userId);

            foreach($sessions as $session) {
                if((bool) $session['is_completed']) {
                    $this->statsRepository->upsertOnGameCompletion(
                        $userId,
                        (int) $session['franchise_id'],
                        (int) $session['attempts_count'],
                        (bool) $session['solved'],
                        new \DateTimeImmutable($session['challenge_date'])
                    );
                }
            }

            return count($sessions);
        });
    }
}