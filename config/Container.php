<?php declare(strict_types = 1);

use App\Core\SessionManager;
use App\Service\AuthSession;
use App\Core\Mailer;
use App\Model\Repository\FranchiseRepository;
use App\Model\Repository\IFranchiseRepository;
use App\Model\Repository\CharacterRepository;
use App\Model\Repository\DailyChallengeRepository;
use App\Model\Repository\FriendshipRepository;
use App\Model\Repository\GameAttemptRepository;
use App\Model\Repository\GameSessionRepository;
use App\Model\Repository\ICharacterRepository;
use App\Model\Repository\IDailyChallengeRepository;
use App\Model\Repository\IFriendshipRepository;
use App\Model\Repository\IGameAttemptRepository;
use App\Model\Repository\IGameSessionRepository;
use App\Model\Repository\IPasswordResetRepository;
use App\Model\Repository\IRateLimitRepository;
use App\Model\Repository\IUserFavouritesRepository;
use App\Model\Repository\IUserFranchiseStatsRepository;
use App\Model\Repository\UserRepository;
use App\Model\Repository\IUserRepository;
use App\Model\Repository\PasswordResetRepository;
use App\Model\Repository\RateLimitRepository;
use App\Model\Repository\UserFavouritesRepository;
use App\Model\Repository\UserFranchiseStatsRepository;
use App\Service\CharacterComparisonService;
use App\Service\DailyChallengeService;
use App\Service\FriendService;
use App\Service\GameService;
use App\Service\GameSessionService;
use App\Service\GuestDataMigrationService;
use App\Service\LoginService;
use App\Service\PasswordService;
use App\Service\ProfileService;
use App\Service\RateLimiter;
use App\Service\RegistrationService;
use App\Service\UserFranchiseStatsService;

return [
    // Infrastructure
    \PDO::class => function() {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $_ENV['DB_HOST'], $_ENV['DB_NAME'], $_ENV['DB_CHARSET']);
        
        $pdo = new \PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASS'], [
            \PDO::ATTR_ERRMODE              => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE   => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES     => false
        ]);

        // Force NOW(), CURDATE() and DEFAULT current_timestamp() to use PHP (APP_TIMEZONE)
        $pdo->exec(sprintf("SET time_zone = '%s'", (new \DateTimeImmutable())->format('P')));

        return $pdo;
    },


    /* ----- AUTOWIRING ----- */

    // Repositories
    IFranchiseRepository::class             => \DI\autowire(FranchiseRepository::class),
    ICharacterRepository::class             => \DI\autowire(CharacterRepository::class),
    IUserRepository::class                  => \DI\autowire(UserRepository::class),
    IUserFranchiseStatsRepository::class    => \DI\autowire(UserFranchiseStatsRepository::class),
    IGameSessionRepository::class           => \DI\autowire(GameSessionRepository::class),
    IGameAttemptRepository::class           => \DI\autowire(GameAttemptRepository::class),
    IDailyChallengeRepository::class        => \DI\autowire(DailyChallengeRepository::class),
    IUserFavouritesRepository::class        => \DI\autowire(UserFavouritesRepository::class),
    IPasswordResetRepository::class         => \DI\autowire(PasswordResetRepository::class),
    IRateLimitRepository::class             => \DI\autowire(RateLimitRepository::class),
    IFriendshipRepository::class            => \DI\autowire(FriendshipRepository::class),

    // Core
    SessionManager::class   => \DI\autowire(SessionManager::class),
    Mailer::class           => \DI\autowire(Mailer::class),

    // Services
    AuthSession::class                  => \DI\autowire(AuthSession::class),
    LoginService::class                 => \DI\autowire(LoginService::class),
    RegistrationService::class          => \DI\autowire(RegistrationService::class),
    GameService::class                  => \DI\autowire(GameService::class),
    GameSessionService::class           => \DI\autowire(GameSessionService::class),
    CharacterComparisonService::class   => \DI\autowire(CharacterComparisonService::class),
    ProfileService::class               => \DI\autowire(ProfileService::class),
    UserFranchiseStatsService::class    => \DI\autowire(UserFranchiseStatsService::class),
    DailyChallengeService::class        => \DI\autowire(DailyChallengeService::class),
    GuestDataMigrationService::class    => \DI\autowire(GuestDataMigrationService::class),
    PasswordService::class              => \DI\autowire(PasswordService::class),
    RateLimiter::class                  => \DI\autowire(RateLimiter::class)->constructorParameter('rules', require BASE_PATH . 'config/RateLimits.php'),
    FriendService::class                => \DI\autowire(FriendService::class)
];