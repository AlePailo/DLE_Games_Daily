<?php declare(strict_types = 1);

namespace App\Service;

use App\Model\Repository\IUserRepository;
use App\Exception\AuthException;
use App\Model\Entity\User;

class LoginService {
    public function __construct(
        private IUserRepository $userRepository
    ){}

    public function loginLocal(string $email, string $password) : User {
        $user = $this->userRepository->findByEmail($email);

        if($user === null) {
            throw AuthException::invalidCredentials();
        }

        $userPassword = $this->userRepository->findUserPasswordByUserId($user->getId());

        if($userPassword === null || !$userPassword->verifyPassword($password)) {
            throw AuthException::invalidCredentials();
        }

        if(!$user->isVerified()) {
            throw AuthException::emailNotVerified();
        }

        if($userPassword->needsRehash()) {
            try {
                $this->userRepository->updatePasswordHash($user->getId(), password_hash($password, PASSWORD_DEFAULT));
            } catch(\Throwable $e) {
                error_log('Password rehash failed: ' . $e->getMessage());
            }
        }

        return $user;
    }
}