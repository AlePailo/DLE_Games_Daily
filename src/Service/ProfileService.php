<?php declare(strict_types = 1);

namespace App\Service;

use App\Model\Repository\IUserRepository;
use App\Model\Entity\User;
use App\Service\UserInputValidator;

class ProfileService {
    public function __construct(
        private IUserRepository $userRepository,
        private AvatarService $avatarService
    ){}

    public function getUserData(int $userId) : ?User {
        return $this->userRepository->findById($userId);
    }

    public function updateProfile(int $userId, string $username, string $userIconUrl, User $currentUser): bool {
        $usernameChanged = $username !== $currentUser->getUsername();
        $avatarChanged   = $userIconUrl !== $currentUser->getUserIconUrl();

        if (!$usernameChanged && !$avatarChanged) {
            return false;
        }

        if($usernameChanged) {
            $error = UserInputValidator::username($username);
            if($error !== null) {
                throw \App\Exception\AuthException::invalidInput($error);
            }

            if(!$this->checkUsernameAvailability($username, $userId)) {
                throw \App\Exception\AuthException::usernameAlreadyTaken();
            }
        }

        if($avatarChanged && !$this->avatarService->isValid($userIconUrl)) {
            throw \App\Exception\AuthException::invalidAvatar();
        }

        try {
            $this->userRepository->updateProfile($userId, $username, $userIconUrl);
        } catch(\PDOException $e) {
            // Another request took this same username after the last check
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                throw \App\Exception\AuthException::usernameAlreadyTaken();
            }
            throw $e;
        }

        return true;
    }

    // The excludedUserId is used for calls like the one in updateProfile (e.g. an user can change his name from alex123 to Alex123) 
    // without worrying about duplicates in db (still blocked by db or just by calling this method without the excludedUserId parameter)
    public function checkUsernameAvailability(string $username, ?int $excludedUserId = null) : bool {
        $existing = $this->userRepository->findByUsername($username);

        return $existing === null || $existing->getId() === $excludedUserId;
    }
}