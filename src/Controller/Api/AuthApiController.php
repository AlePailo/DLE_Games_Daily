<?php declare(strict_types = 1);

namespace App\Controller\Api;

use App\Controller\ApiController;
use App\Core\SessionManager;
use App\Service\RegistrationService;

class AuthApiController extends ApiController {
    public function __construct(
        private RegistrationService $registrationService,
        protected SessionManager $sessionManager
    ) {
        parent::__construct($sessionManager);
    }

    public function checkUsername(array $vars) : void {
        $username = trim($this->query('username'));

        $this->renderJson(['available' => !empty($username) && !$this->registrationService->usernameExists($username)]);
    }

    public function checkEmail(array $vars) : void {
        $email = trim($_GET['email'] ?? '');

        $this->renderJson(['available' => !empty($email) && !$this->registrationService->emailExists($email)]);
    }
}