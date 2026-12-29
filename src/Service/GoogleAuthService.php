<?php declare(strict_types = 1);

namespace App\Service;

use App\Core\Transaction;
use App\Model\Entity\User;
use App\Model\Enum\Provider;
use App\Model\Repository\IUserRepository;
use League\OAuth2\Client\Provider\Google;
use League\OAuth2\Client\Provider\GoogleUser;

class GoogleAuthService {
    public function __construct(
        private IUserRepository $userRepository,
        private AvatarService $avatarService,
        private Transaction $transaction
    ) {}

    public function client() : Google {
        return new Google([
            'clientId'      => $_ENV['GOOGLE_CLIENT_ID'],
            'clientSecret'  => $_ENV['GOOGLE_CLIENT_SECRET'],
            'redirectUri'   => rtrim($_ENV['APP_URL'], '/') . rtrim(BASE_URL, '/') . '/auth/google/callback'
        ]);
    }

    // Returns [User, bool isNewAccount], or null if Google does not guarantee the email
        public function authenticate(string $code) : ?array {
            $client = $this->client();
            $token = $client->getAccessToken('authorization_code', ['code' => $code]);
            $owner = $client->getResourceOwner($token);
            if(!$owner instanceof GoogleUser) return null;

            $providerId = (string) $owner->getId();
            $user = $this->userRepository->findByOAuthProvider(Provider::Google->value, $providerId);
            if($user !== null) return [$user, false];

            $email = $owner->getEmail();
            if(!$email || ($owner->toArray()['email_verified'] ?? false) !== true) return null;

            [$userId, $isNew] = $this->transaction->run(function() use($email, $providerId) {
                $existing = $this->userRepository->findByEmail($email);
                $userId = $existing?->getId() ?? $this->userRepository->createUser($this->generateUsername(), $email, $this->avatarService->getRandomAvatar());

                if($existing === null || !$existing->isVerified()) {
                    $this->userRepository->deletePasswordCredentials($userId);
                    $this->userRepository->markAsVerified($userId);
                }

                $this->userRepository->createOAuthIdentity($userId, Provider::Google->value, $providerId);
                return [$userId, $existing === null];
            });

            return [$this->userRepository->findById($userId), $isNew];
        }

        private function generateUsername() : string {
            do {
                $username = 'player' . random_int(100000, 999999);
            } while($this->userRepository->findByUsername($username) !== null);

            return $username;
        }
}