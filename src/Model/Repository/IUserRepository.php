<?php declare(strict_types = 1);

namespace App\Model\Repository;

use App\Model\Entity\User;
use App\Model\Entity\UserPassword;

interface IUserRepository {
    public function findById(int $id) : ?User;
    public function findByEmail(string $email) : ?User;
    public function findByUsername(string $username) : ?User;
    public function findByRememberToken(string $hashedToken) : ?User;

    //Find user associated hashed pass for local login
    public function findUserPasswordByUserId(int $userId) : ?UserPassword;
    public function findUserPasswordByToken(string $token): ?UserPassword;

    //OAuthLogin
    public function findByOAuthProvider(string $provider, string $provider_id) : ?User;

    //public function createLocalUser(string $username, string $email, string $passwordHash, string $token, \DateTimeImmutable $expiresAt, string $avatar) : int;
    //public function createOAuthUser(string $username, string $email, string $provider, string $providerId, string $avatar) : int;
    public function createUser(string $username, string $email, string $avatar) : int;
    public function createOAuthIdentity(int $userId, string $provider, string $providerId) : void;
    public function createPasswordCredentials(int $userId, string $passwordHash, string $token, \DateTimeImmutable $expiresAt) : void;

    public function markAsVerified(int $id) : void;
    public function updateVerificationToken(int $userId, string $hashedToken, \DateTimeImmutable $expiresAt) : void;
    public function removeVerificationToken(int $userId) : void;

    public function shortenRememberToken(string $hashedToken, \DateTimeImmutable $until) : void;
    public function deleteExpiredRememberTokens(int $userId) : void;
    public function saveRememberToken(int $userId, string $hash, \DateTimeImmutable $expires) : void;
    public function deleteRememberToken(string $hashedToken) : void;

    public function updateUsername(int $id, string $newUsername) : void;
    public function updateUserIconUrl(int $id, string $newUrl) : void;
    public function updateProfile(int $id, string $newUsername, string $newUrl) : void;

    public function updatePasswordHash(int $userId, string $passwordHash) : void;
    public function touchPasswordChangedAt(int $userId, \DateTimeImmutable $at) : void;
    public function deleteAllRememberTokens(int $userId) : void;
}