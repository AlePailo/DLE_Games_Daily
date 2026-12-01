<?php declare(strict_types = 1);

use App\Controller\Api\FavouriteApiController;
use App\Controller\Api\GameApiController;
use App\Controller\Web\AuthController;
use App\Controller\Web\FranchiseController;
use App\Controller\Web\HomeController;
use App\Controller\Web\GameController;
use App\Controller\Web\LeaderboardsController;
use App\Controller\Web\ProfileController;
use App\Controller\Api\LeaderboardsApiController;

return function(FastRoute\RouteCollector $r) {
    $r->addRoute('GET', '/', [HomeController::class, 'index']);
    $r->addRoute('GET', '/games', [FranchiseController::class, 'index']);
    $r->addRoute('GET', '/leaderboards', [LeaderboardsController::class, 'index']);
    $r->addRoute('GET', '/profile', [ProfileController::class, 'index', 'auth' => true]);
    $r->addRoute('POST', '/profile/update', [ProfileController::class, 'update', 'auth' => true]);
    
    $r->addRoute('GET', '/login', [AuthController::class, 'loginForm']);
    $r->addRoute('POST', '/login', [AuthController::class, 'login']);
    $r->addRoute('GET', '/register', [AuthController::class, 'registerForm']);
    $r->addRoute('POST', '/register', [AuthController::class, 'register']);
    $r->addRoute('POST', '/logout', [AuthController::class, 'logout']);
    $r->addRoute('GET', '/verify', [AuthController::class, 'verifyEmail']);
    $r->addRoute('POST', '/resend-verification', [AuthController::class, 'resendVerification']);

    /*
    $r->addRoute('GET', '/api/check/username', [AuthController::class, 'checkUsername']);
    $r->addRoute('GET', '/api/check/email', [AuthController::class, 'checkEmail']);
    */

    $r->addRoute('GET', '/api/leaderboards', [LeaderboardsApiController::class, 'fetch']);
    $r->addRoute('POST', '/api/favourites/toggle', [FavouriteApiController::class, 'toggle', 'auth' => true]);
    
    $r->addRoute('POST', '/api/play/{slug}/attempt', [GameApiController::class, 'attempt']);
    $r->addRoute('POST', '/api/play/{slug}/surrender', [GameApiController::class, 'surrender']);
    $r->addRoute('GET', '/play/{slug}', [GameController::class, 'start']);
};