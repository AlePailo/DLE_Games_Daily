<?php declare(strict_types = 1);

namespace App\Service;

use App\Core\SessionManager;
use App\Model\Repository\IUserRepository;
use App\Model\Entity\User;

class AuthSession {
    public function __construct(
        private SessionManager $sessionManager,
        private IUserRepository $userRepository
    ){}


    // ----- Auto-login -----

    public function attemptAutoLogin() : ?User {
        $userId = $this->sessionManager->getUserId();
        if($userId !== null) {
            $user = $this->userRepository->findById($userId);

            if($user === null || $this->isSessionStale($user)) {
                $this->sessionManager->endAuthentication();
                return null;
            }

            return $user;
        }

        $token = $this->sessionManager->getRememberToken();
        if($token === null) {
            return null;
        }

        $hashedToken = hash('sha256', $token);
        $user = $this->userRepository->findByRememberToken($hashedToken);

        if($user === null) {
            $this->sessionManager->clearRememberCookie();
            return null;
        }

        $this->sessionManager->regenerateAndSet(
            $user->getId(), 
            $user->getUsername(), 
            $user->getUserIconUrl()
        );

        // ROTATE TOKEN: deletes old token and creates a new one for the current device
        $this->rotateRememberToken($user->getId(), $hashedToken);

        return $user;
    }

    private function isSessionStale(User $user) : bool {
        $changedAt = $user->passwordChangedAt();

        if($changedAt === null) {
            return false;
        }

        $authTime = $this->sessionManager->getAuthTime();

        return $authTime === null || $authTime < $changedAt->getTimestamp();
    }


    // ----- Session creation -----

    public function createSessionForUser(User $user, bool $remember) : void {
        $this->sessionManager->regenerateAndSet($user->getId(), $user->getUsername(), $user->getUserIconUrl());

        if($remember) {
            $this->createRememberToken($user->getId());
        }
    }


    // ----- Remember me methods -----

    private function createRememberToken(int $userId) : void {
        $this->userRepository->deleteExpiredRememberTokens($userId);
        
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        $expires = new \DateTimeImmutable('+30 days');

        $this->userRepository->saveRememberToken($userId, $hashedToken, $expires);
        $this->sessionManager->setRememberCookie($token, $expires);
    }

    private function rotateRememberToken(int $userId, string $oldHashedToken): void {
        // Token is kept valid for a short amount of time so that simultaneous request (which carry the same cookie) don't force a logout cause of token mismatch
        $this->userRepository->shortenRememberToken($oldHashedToken, new \DateTimeImmutable('+1 minute'));

        $this->createRememberToken($userId);
    }


    // ----- Logout -----

    public function logout() : void {
        $token = $this->sessionManager->getRememberToken();
        if($token !== null) {
            $this->userRepository->deleteRememberToken(hash('sha256', $token));
            $this->sessionManager->clearRememberCookie();
        }
        
        $this->sessionManager->endAuthentication();
    }
}