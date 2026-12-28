<?php declare(strict_types = 1);

namespace App\Controller\Web;

use App\Controller\WebController;
use App\Core\SessionManager;
use App\Exception\AuthException;
use App\Exception\TooManyRequestsException;
use App\Service\AuthSession;
use App\Service\AvatarService;
use App\Service\PasswordService;
use App\Service\ProfileService;
use App\Service\RateLimiter;
use App\Service\UserFranchiseStatsService;
use App\Service\UserInputValidator;

class ProfileController extends WebController {
    public function __construct(
        SessionManager $sessionManager,
        private ProfileService $profileService,
        private UserFranchiseStatsService $statsService,
        private AuthSession $authSession,
        private AvatarService $avatarService,
        private PasswordService $passwordService,
        private RateLimiter $rateLimiter
    ) {
        parent::__construct($sessionManager);
    }

    public function index(array $vars) : void {
        $userId = $this->sessionManager->getUserId();

        $userData = $this->profileService->getUserData($userId);
        if($userData === null) {
            $this->authSession->logout();
            $this->redirect('login');
            return;
        }

        $aggregatedStats = $this->statsService->getAggregatedStatsByUser($userId);
        $franchiseStats = $this->statsService->getStatsByUser($userId);

        $this->render('profile', [
            'title' => 'Profile | DLE Games Daily',
            'user' => $userData,
            'globalStats' => $aggregatedStats,
            'franchise_stats'  => $franchiseStats,
            'avatars' => $this->avatarService->getAvailableAvatars(),
            'hasPassword' => $this->passwordService->hasPassword($userId),
            'css' => ['profile.css'],
            'js' => ['profile.js'],
            ...$this->passwordRules()
        ]);
    }

    public function update(array $vars) : void {
        $userId = $this->sessionManager->getUserId();

        $username = trim($this->post('username'));
        $userIconUrl = $this->post('avatar');

        $user = $this->profileService->getUserData($userId);
        if ($user === null) {
            $this->authSession->logout();
            $this->redirect('login');
            return;
        }

        try {
            $updated = $this->profileService->updateProfile($userId, $username, $userIconUrl, $user);

            if($updated) {
                $this->sessionManager->updateUserSession($username, $userIconUrl);
                $this->sessionManager->setFlash('success', 'Profile updated successfully.');
            } else {
                $this->sessionManager->setFlash('info', 'No changes were made.');
            }
        } catch(AuthException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
        }

        $this->redirect('profile');
    }

    public function changePassword(array $vars) : void {
        $userId = $this->sessionManager->getUserId();

        $currentPassword = $this->post('current_password');
        $newPassword = $this->post('new_password');
        $confirmPassword = $this->post('confirm_password');

        $errors = array_values(array_filter([
            $currentPassword === '' ? 'Current password is required.' : null,
            UserInputValidator::password($newPassword),
            $newPassword !== $confirmPassword ? 'Passwords do not match.' : null
        ]));

        if(!empty($errors)) {
            $this->sessionManager->setFlash('error', $errors);
            $this->redirect('profile');
            return;
        }

        $userKey = (string)$userId;

        // Read it now: the service wipes every remember token
        $hadRememberToken = $this->sessionManager->getRememberToken() !== null;

        try {
            $this->rateLimiter->check('change_password_user', $userKey);
            $user = $this->passwordService->changePassword($userId, $currentPassword, $newPassword);
        } catch(TooManyRequestsException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->redirect('profile');
            return;
        } catch(AuthException $e) {
            if($e->getCode() === AuthException::INCORRECT_PASSWORD) {
                $this->rateLimiter->hit('change_password_user', $userKey);
            }
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->redirect('profile');
            return;
        }

        $this->rateLimiter->clear('change_password_user', $userKey);
    
        // Keep this device logged in: new session id, fresh auth_time, new remember token if it had one
        $this->authSession->createSessionForUser($user, $hadRememberToken);

        $this->sessionManager->setFlash('success', 'Password updated. Your other devices have been logged out.');
        $this->redirect('profile');
    }

    private function passwordRules() : array {
        return [
            'passwordMin' => UserInputValidator::PASSWORD_MIN_LENGTH,
            'passwordMax' => UserInputValidator::PASSWORD_MAX_LENGTH
        ];
    }
}