<?php declare(strict_types = 1);

namespace App\Controller\Api;

use App\Controller\ApiController;
use App\Core\SessionManager;
use App\Service\ProfileService;
use App\Service\UserInputValidator;

class UserApiController extends ApiController {
    public function __construct(
        private ProfileService $profileService,
        protected SessionManager $sessionManager
    ) {
        parent::__construct($sessionManager);
    }

    public function checkUsername(array $vars) : void {
        $username = trim($this->query('username'));

        $formatError = UserInputValidator::username($username);
        if($formatError !== null) {
            $this->renderJson(['success' => true, 'available' => false, 'message' => $formatError]);
            return;
        }

        $available = $this->profileService->checkUsernameAvailability($username, $this->sessionManager->getUserId());

        $this->renderJson([
            'success' => true,
            'available' => $available,
            'message' => $available ? null : 'Username already taken'
        ]);
    }
}

