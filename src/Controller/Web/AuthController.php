<?php declare(strict_types = 1);

namespace App\Controller\Web;

use App\Controller\WebController;
use App\Core\SessionManager;
use App\Exception\AuthException;
use App\Service\AuthSession;
use App\Service\GuestDataMigrationService;
use App\Service\LoginService;
use App\Service\RegistrationService;
use App\Service\UserInputValidator;

class AuthController extends WebController {
    public function __construct(
        private LoginService $loginService,
        private RegistrationService $registrationService,
        private AuthSession $authSession,
        private GuestDataMigrationService $guestDataMigrationService,
        SessionManager $sessionManager
    ) {
        parent::__construct($sessionManager);
    }

    public function loginForm(array $vars) : void {
        $this->redirectIfLoggedIn();
        $this->renderAuthForm('login', 'Login | DLE Games Daily');
    }

    public function login(array $vars) : void {
        $this->redirectIfLoggedIn();

        $email = trim($this->post('email'));
        $password = $this->post('password');
        $remember = isset($_POST['remember']);


        if(empty($email) || empty($password)) {
            $this->sessionManager->setFlash('error', 'Fill in all fields');
            $this->sessionManager->setFlash('oldInput', ['email' => $email]);
            $this->redirect('login');
            return;
        }

        try {
            $user = $this->loginService->loginLocal($email, $password);
            $this->authSession->createSessionForUser($user, $remember);
            $this->adoptGuestProgress($user->getId());
            $this->redirect($this->sessionManager->pullIntendedUrl() ?? '');
        } catch(AuthException $e) {
            if ($e->getCode() === AuthException::EMAIL_NOT_VERIFIED) {
                $this->sessionManager->setFlash('show_resend', true);
            }
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->sessionManager->setFlash('oldInput', ['email' => $email]);
            $this->redirect('login');
            return;
        }
    }

    public function registerForm(array $vars) : void {
        $this->redirectIfLoggedIn();

        $this->renderAuthForm('register', 'Register | DLE Games Daily');
    }

    public function register(array $vars) : void {
        $this->redirectIfLoggedIn();

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = array_values(array_filter([
            (empty($username) || empty($email) || empty($password)) ? 'All fields required.' : null,
            UserInputValidator::email($email),
            UserInputValidator::password($password),
            $password !== $confirmPassword ? 'Passwords do not match.' : null,
            UserInputValidator::username($username)
        ]));

        if(!empty($errors)) {
            $this->sessionManager->setFlash('error', $errors);
            $this->sessionManager->setFlash('oldInput', ['username' => $username, 'email' => $email]);
            $this->redirect('register');
            return;
        }

        try {
            $result = $this->registrationService->registerLocalUser($username, $email, $password);
            $this->adoptGuestProgress($result->user->getId());

            if($result->verificationEmailSent) {
                $this->sessionManager->setFlash('success', 'Registration completed! Check your email box.');
            } else {
                $this->sessionManager->setFlash('error', 'Account created, but we could not send the verification email. Try logging in to request a new one.');
            }
            $this->redirect('login');
        } catch(AuthException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->sessionManager->setFlash('oldInput', ['username' => $username, 'email' => $email]);
            $this->redirect('register');
        }
    }

    public function verifyEmail(array $vars) : void {
        $token = $_GET['token'] ?? '';
        if(empty($token)) {
            $this->sessionManager->setFlash('error', 'Missing token');
            $this->redirect('login');
            return;
        }

        try {
            $this->registrationService->verifyEmail($token);
            $this->sessionManager->setFlash('success', 'Email verified! You can now login.');
            $this->redirect('login');
        } catch(AuthException $e) {
            $message = match($e->getCode()) {
                AuthException::EXPIRED_TOKEN => 'Verification link expired. Request a new one.',
                AuthException::INVALID_TOKEN => 'Verification link is invalid. Request a new one.',
                default => 'An error occurred. Try again.'
            };
            $this->sessionManager->setFlash('error', $message);
            $this->redirect('login');
        }
    }

    public function resendVerification(array $vars) : void {
        $email = trim($_POST['email'] ?? '');

        if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sessionManager->setFlash('error', 'Invalid or missing email address.');
            $this->redirect('login');
            return;
        }

        try {
            $this->registrationService->resendVerification($email);
            $this->sessionManager->setFlash('success', 'If an account exists with this email, a new verification link has been sent.');
            $this->redirect('login');
        } catch (AuthException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->redirect('login');
        } catch(\Exception $e) {
            $this->sessionManager->setFlash('error', 'Could not send the email. Please try again later.');
            $this->redirect('login');
        }
    }

    public function logout(array $vars) : void {
        $this->authSession->logout();
        $this->redirect('login');
    }

    public function adoptGuestProgress(int $userId) : void {
        $guestToken = $this->sessionManager->getGuestToken();
        if($guestToken === null) {
            return;
        }

        try {
            $this->guestDataMigrationService->migrate($guestToken, $userId);
            $this->sessionManager->clearGuestToken();
        } catch (\Throwable $e) {
            error_log('Guest data migration failed: ' . $e);
        }
    }

    private function renderAuthForm(string $view, string $title, array $css = ['auth.css'], array $js = ['formHandler.js']) : void {
        $this->render("auth/{$view}", [
            'title' => $title,
            'css' => $css,
            'js' => $js
        ], false);
    }
    
    private function redirectIfLoggedIn() : void {
        if($this->sessionManager->isLoggedIn()) {
            $this->redirect('');
            return;
        }
    }
}