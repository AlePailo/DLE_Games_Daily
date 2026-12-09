<?php declare(strict_types = 1);

namespace App\Service;

use App\Core\Mailer;
use App\Core\Transaction;
use App\Model\Repository\IUserRepository;
use App\Exception\AuthException;
use App\Model\DTO\RegistrationResult;

class RegistrationService {
    public function __construct(
        private Mailer $mailer,
        private IUserRepository $userRepository,
        private AvatarService $avatarService,
        private Transaction $transaction
    ){}

    // ----- Registration -----

    public function registerLocalUser(string $username, string $email, string $plainPassword) : RegistrationResult {
        if($this->usernameExists($username)) {
            throw AuthException::usernameAlreadyTaken();
        }

        if($this->emailExists($email)) {
            throw AuthException::emailAlreadyTaken();
        }

        $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

        $verificationToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $verificationToken);
        $expiresAt = new \DateTimeImmutable('+1 day');

        $avatar = $this->avatarService->getRandomAvatar();

        try {
            $userId = $this->transaction->run(function() use($username, $email, $avatar, $hashedPassword, $hashedToken, $expiresAt) {
                $userId = $this->userRepository->createUser($username, $email, $avatar);
                $this->userRepository->createPasswordCredentials($userId, $hashedPassword, $hashedToken, $expiresAt);

                return $userId;
            });
        } catch (\PDOException $e) {
            if((int)($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }

            // Another request already registered the same username or email after the checks above
            throw match(true) {
                $this->usernameExists($username) => AuthException::usernameAlreadyTaken(),
                $this->emailExists($email) => AuthException::emailAlreadyTaken(),
                default => AuthException::duplicateEntry()
            };
        }

        return new RegistrationResult(
            $this->userRepository->findById($userId),
            $this->sendVerificationEmail($email, $verificationToken)
        );
    }



    // ----- Email verification methods -----

    public function verifyEmail(string $rawToken) : void {
        $hashedToken = hash('sha256', $rawToken);
        $userPassword = $this->userRepository->findUserPasswordByToken($hashedToken);

        if($userPassword === null) {
            throw AuthException::invalidToken();
        }

        if($userPassword->isTokenExpired()) {
            throw AuthException::expiredToken();
        }

        $this->transaction->run(function() use($userPassword) {
            $this->userRepository->markAsVerified($userPassword->getUserId());
            $this->userRepository->removeVerificationToken($userPassword->getUserId());
        });
    }


    public function resendVerification(string $email) : void {
        $user = $this->userRepository->findByEmail($email);

        if($user === null || $user->isVerified()) {
            return;
        }

        $userPassword = $this->userRepository->findUserPasswordByUserId($user->getId());
    
        if ($userPassword === null) {
            return;
        }

        // 2 minutes cooldown before another verification email request
        if ($userPassword->getVerificationSentAt() !== null) {
            $cooldown = new \DateTimeImmutable('-2 minutes');
            if ($userPassword->getVerificationSentAt() > $cooldown) {
                throw AuthException::resendCooldown();
            }
        }

        $newVerificationToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $newVerificationToken);
        $expiresAt = new \DateTimeImmutable('+1 day');

        $this->userRepository->updateVerificationToken($user->getId(), $hashedToken, $expiresAt);

        if(!$this->sendVerificationEmail($email, $newVerificationToken)) {
            throw AuthException::emailSendFailed();
        }
    }


    public function emailExists(string $email) : bool {
        return $this->userRepository->findByEmail($email) !== null;
    }

    public function usernameExists(string $username) : bool {
        return $this->userRepository->findByUsername($username) !== null;
    }

    private function sendVerificationEmail(string $email, string $rawToken) : bool {
        try {
            $this->mailer->sendVerification($email, $rawToken);
            return true;
        } catch(\Throwable $e) {
            error_log('Verification email failed: ' . $e->getMessage());
            return false;
        }
    }
}