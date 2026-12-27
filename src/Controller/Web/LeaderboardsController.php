<?php declare(strict_types = 1);

namespace App\Controller\Web;

use App\Controller\WebController;
use App\Core\SessionManager;
use App\Model\Repository\IFranchiseRepository;
use App\Service\UserFranchiseStatsService;

class LeaderboardsController extends WebController {
    public function __construct(
        SessionManager $sessionManager,
        private UserFranchiseStatsService $statsService,
        private IFranchiseRepository $franchiseRepository
    ) {
        parent::__construct($sessionManager);
    }

    public function index(array $vars) : void {
        $metric = $this->query('metric', 'avg_attempts');
        $franchise = $this->query('franchise', 'global');

        $leaderboard = $this->statsService->getLeaderboard($franchise, $metric);
        $franchises = $this->franchiseRepository->findAll();

        $this->render('leaderboards', [
            'title' => 'Leaderboards | DLE Games Daily',
            'leaderboard' => $leaderboard,
            'franchises' => $franchises,
            'metric' => $metric,
            'franchise' => $franchise,
            'css' => ['leaderboards.css'],
            'js' => ['leaderboards.js']
        ]);
    }
}