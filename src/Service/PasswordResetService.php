<?php declare(strict_types = 1);

namespace App\Service;

use App\Core\Mailer;
use App\Core\Transaction;
use App\Exception\AuthException;
use App\Model\Repository\IPasswordResetRepository;
use App\Model\Repository\IUserRepository;

class PasswordResetService {
    public function __construct(
        private IUserRepository $userRepository,
        private IPasswordResetRepository $passwordResetRepository,
        private Mailer $mailer,
        private Transaction $transaction
    ) {}

    // Silent on every "no": the caller shows the same message either way
    public function requestReset(string $email) : void {
        $user = $this->userRepository->findByEmail($email);

        if($user === null || $this->userRepository->findUserPasswordByUserId($user->getId()) === null) {
            return;
        }

        $lastRequest = $this->passwordResetRepository->findLastRequestedAt($user->getId());
        if($lastRequest !== null && $lastRequest > new \DateTimeImmutable('-2 minutes')) {
            return;
        }

        $rawToken = bin2hex(random_bytes(32));

        $this->passwordResetRepository->upsert(
            $user->getId(),
            hash('sha256', $rawToken),
            new \DateTimeImmutable('+1 hour')
        );

        try {
            $this->mailer->sendPasswordReset($email, $rawToken);
        } catch(\Throwable $e) {
            error_log('Password reset email failed: ' . $e->getMessage());
            // Free the cooldown so a retry is possible right away
            $this->passwordResetRepository->delete($user->getId());
        }
    }

    public function isTokenValid(string $rawToken) : bool {
        return $this->passwordResetRepository->findValidUserId(hash('sha256', $rawToken)) !== null;
    }

    public function resetPassword(string $rawToken, string $newPassword) : void {
        $hashedToken = hash('sha256', $rawToken);
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $userId = $this->transaction->run(function() use($hashedToken, $newHash) {
            $userId = $this->passwordResetRepository->findValidUserId($hashedToken, true);

            if($userId === null) {
                throw AuthException::invalidToken();
            }

            $this->userRepository->updatePasswordHash($userId, $newHash);
            $this->userRepository->touchPasswordChangedAt($userId);
            $this->userRepository->deleteAllRememberTokens($userId);

            // Being able to use the link proves control of the mailbox
            $this->userRepository->markAsVerified($userId);
            $this->userRepository->removeVerificationToken($userId);

            $this->passwordResetRepository->delete($userId);

            return $userId;
        });

        try {
            $user = $this->userRepository->findById($userId);

            if($user !== null) {
                $this->mailer->sendPasswordChanged($user->getEmail());
            }
        } catch(\Throwable $e) {
            error_log('Password changed email failed: ' . $e->getMessage());
        }
    }
}