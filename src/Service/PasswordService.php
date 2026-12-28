<?php declare(strict_types = 1);

namespace App\Service;

use App\Core\Mailer;
use App\Core\Transaction;
use App\Exception\AuthException;
use App\Model\Entity\User;
use App\Model\Repository\IPasswordResetRepository;
use App\Model\Repository\IUserRepository;

class PasswordService {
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

        $userId = $this->transaction->run(function() use($hashedToken, $newPassword) {
            $userId = $this->passwordResetRepository->findValidUserId($hashedToken, true);

            if($userId === null) {
                throw AuthException::invalidToken();
            }

            $current = $this->userRepository->findUserPasswordByUserId($userId);

            if($current !== null && $current->verifyPassword($newPassword)) {
                throw AuthException::samePassword();
            }

            $this->applyNewPassword($userId, $newPassword);

            // Being able to use the link proves control of the mailbox
            $this->userRepository->markAsVerified($userId);
            $this->userRepository->removeVerificationToken($userId);
            $this->passwordResetRepository->delete($userId);

            return $userId;
        });

        $user = $this->userRepository->findById($userId);
        if($user !== null) {
            $this->notifyPasswordChanged($user);
        }
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword) : User {
        $this->transaction->run(function() use($userId, $currentPassword, $newPassword) {
            $userPassword = $this->userRepository->findUserPasswordByUserId($userId);

            if($userPassword === null || !$userPassword->verifyPassword($currentPassword)) {
                throw AuthException::incorrectPassword();
            }

            if($currentPassword === $newPassword) {
                throw AuthException::samePassword();
            }

            $this->applyNewPassword($userId, $newPassword);

            $this->passwordResetRepository->delete($userId);
        });

        $user = $this->userRepository->findById($userId)
            ?? throw new \RuntimeException('User not found after password change.');
        
        $this->notifyPasswordChanged($user);

        return $user;
    }

    public function hasPassword(int $userId) : bool {
        return $this->userRepository->findUserPasswordByUserId($userId) !== null;
    }

    private function applyNewPassword(int $userId, string $newPassword) : void {
        $this->userRepository->updatePasswordHash($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        $this->userRepository->touchPasswordChangedAt($userId, new \DateTimeImmutable());
        $this->userRepository->deleteAllRememberTokens($userId);
    }

    private function notifyPasswordChanged(User $user) : void {
        try {
            $this->mailer->sendPasswordChanged($user->getEmail());
        } catch(\Throwable $e) {
            error_log('Password changed email failed: ' . $e->getMessage());
        }
    }
}