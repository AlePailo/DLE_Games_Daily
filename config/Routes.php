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
use App\Controller\Api\UserApiController;
use App\Controller\Web\FriendController;
use App\Controller\Api\FriendApiController;

return function(FastRoute\RouteCollector $r) {
    $r->addRoute('GET', '/', [HomeController::class, 'index']);
    $r->addRoute('GET', '/games', [FranchiseController::class, 'index']);
    $r->addRoute('GET', '/leaderboards', [LeaderboardsController::class, 'index']);
    $r->addRoute('GET', '/profile', [ProfileController::class, 'index', 'auth' => true]);
    $r->addRoute('POST', '/profile/update', [ProfileController::class, 'update', 'auth' => true]);
    $r->addRoute('POST', '/profile/password', [ProfileController::class, 'changePassword', 'auth' => true]);
    
    $r->addRoute('GET', '/login', [AuthController::class, 'loginForm']);
    $r->addRoute('POST', '/login', [AuthController::class, 'login']);
    $r->addRoute('GET', '/register', [AuthController::class, 'registerForm']);
    $r->addRoute('POST', '/register', [AuthController::class, 'register', 'throttle' => 'register_ip']);
    $r->addRoute('POST', '/logout', [AuthController::class, 'logout']);
    $r->addRoute('GET', '/verify', [AuthController::class, 'verifyEmail']);
    $r->addRoute('POST', '/resend-verification', [AuthController::class, 'resendVerification']);

    $r->addRoute('GET', '/auth/google', [AuthController::class, 'googleRedirect']);
    $r->addRoute('GET', '/auth/google/callback', [AuthController::class, 'googleCallback']);

    $r->addRoute('GET',  '/forgot-password', [AuthController::class, 'forgotPasswordForm']);
    $r->addRoute('POST', '/forgot-password', [AuthController::class, 'forgotPassword', 'throttle' => 'forgot_ip']);
    $r->addRoute('GET',  '/reset-password',  [AuthController::class, 'resetPasswordForm']);
    $r->addRoute('POST', '/reset-password',  [AuthController::class, 'resetPassword']);

    $r->addRoute('GET', '/api/check/username', [UserApiController::class, 'checkUsername', 'throttle' => 'username_check_ip']);

    $r->addRoute('GET', '/api/leaderboards', [LeaderboardsApiController::class, 'fetch']);
    $r->addRoute('POST', '/api/favourites', [FavouriteApiController::class, 'set', 'auth' => true]);

    $r->addRoute('GET', '/friends', [FriendController::class, 'index', 'auth' => true]);
    $r->addRoute('POST', '/friends/accept', [FriendController::class, 'accept', 'auth' => true]);
    $r->addRoute('POST', '/friends/remove', [FriendController::class, 'remove', 'auth' => true]);
    $r->addRoute('GET', '/api/friends/search', [FriendApiController::class, 'search', 'auth' => true]);
    $r->addRoute('POST', '/api/friends', [FriendApiController::class, 'add', 'auth' => true]);
    
    $r->addRoute('POST', '/api/play/{slug}/attempt', [GameApiController::class, 'attempt']);
    $r->addRoute('POST', '/api/play/{slug}/surrender', [GameApiController::class, 'surrender']);
    $r->addRoute('GET', '/play/{slug}', [GameController::class, 'start']);
};