<?php declare(strict_types = 1);

namespace App\Controller\Web;

use App\Controller\WebController;
use App\Core\SessionManager;
use App\Exception\AuthException;
use App\Exception\TooManyRequestsException;
use App\Service\AuthSession;
use App\Service\GoogleAuthService;
use App\Service\GuestDataMigrationService;
use App\Service\LoginService;
use App\Service\PasswordService;
use App\Service\RateLimiter;
use App\Service\RegistrationService;
use App\Service\UserInputValidator;

class AuthController extends WebController {
    public function __construct(
        private LoginService $loginService,
        private RegistrationService $registrationService,
        private AuthSession $authSession,
        private GoogleAuthService $googleAuthService,
        private GuestDataMigrationService $guestDataMigrationService,
        private PasswordService $passwordService,
        private RateLimiter $rateLimiter,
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

        $ip = $this->rateLimiter->clientIp();
        $buckets = [
            ['login_email_ip', $email . '|' . $ip],
            ['login_ip', $ip],
            ['login_email', $email]
        ];

        try {
            foreach($buckets as [$rule, $subject]) {
                $this->rateLimiter->check($rule, $subject);
            }

            $user = $this->loginService->loginLocal($email, $password);
            $this->rateLimiter->clear('login_email_ip', $email . '|' . $ip);
            $this->authSession->createSessionForUser($user, $remember);
            $this->adoptGuestProgress($user->getId());
            $this->redirect($this->sessionManager->pullIntendedUrl() ?? '');
        } catch(TooManyRequestsException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->sessionManager->setFlash('oldInput', ['email' => $email]);
            $this->redirect('login');
            return;
        } catch(AuthException $e) {
            if($e->getCode() === AuthException::INVALID_CREDENTIALS) {
                foreach($buckets as [$rule, $subject]) {
                    $this->rateLimiter->hit($rule, $subject);
                }
            }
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

        $this->renderAuthForm('register', 'Register | DLE Games Daily', $this->passwordRules());
    }

    public function register(array $vars) : void {
        $this->redirectIfLoggedIn();

        $username = trim($this->post('username'));
        $email = trim($this->post('email'));
        $password = $this->post('password');
        $confirmPassword = $this->post('confirm_password');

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
        $token = $this->query('token');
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
        $email = trim($this->post('email'));

        if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sessionManager->setFlash('error', 'Invalid or missing email address.');
            $this->redirect('login');
            return;
        }

        $ip = $this->rateLimiter->clientIp();

        try {
            $this->rateLimiter->attempt('resend_verification_ip', $ip);
            $this->registrationService->resendVerification($email);
            $this->sessionManager->setFlash('success', 'If an account exists with this email, a new verification link has been sent.');
            $this->redirect('login');
        } catch(TooManyRequestsException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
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



    public function forgotPasswordForm(array $vars) : void {
        $this->redirectIfLoggedIn();
        $this->renderAuthForm('forgot-password', 'Forgot password | DLE Games Daily');
    }

    public function forgotPassword(array $vars) : void {
        $this->redirectIfLoggedIn();

        $email = trim($this->post('email'));

        if(UserInputValidator::email($email) !== null) {
            $this->sessionManager->setFlash('error', 'Please provide a valid email address.');
            $this->sessionManager->setFlash('oldInput', ['email' => $email]);
            $this->redirect('forgot-password');
            return;
        }

        try {
            $this->rateLimiter->attempt('forgot_email', $email);
            $this->passwordService->requestReset($email);
        } catch(TooManyRequestsException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->sessionManager->setFlash('oldInput', ['email' => $email]);
            $this->redirect('forgot-password');
            return;
        } catch(\Throwable $e) {
            error_log('Password reset request failed: ' . $e);
        }

        // Same message whether the account exists or not
        $this->sessionManager->setFlash('success', 'If an account exists with this email, we sent the instructions to reset the password. If nothing arrives, wait a couple of minutes before trying again.');
        $this->redirect('login');
    }

    public function resetPasswordForm(array $vars) : void {
        $this->redirectIfLoggedIn();

        // The token is in the URL: do not leak it through the Referer header
        header('Referrer-Policy: no-referrer');

        $token = $this->query('token');

        if($token === '' || !$this->passwordService->isTokenValid($token)) {
            $this->sessionManager->setFlash('error', 'This reset link is invalid or has expired. Request a new one.');
            $this->redirect('forgot-password');
            return;
        }

        $this->renderAuthForm('reset-password', 'Reset password | DLE Games Daily', [
            'token' => $token,
            ...$this->passwordRules()
        ]);
    }

    public function resetPassword(array $vars) : void {
        $this->redirectIfLoggedIn();

        $token = $this->post('token');
        $password = $this->post('password');
        $confirmPassword = $this->post('confirm_password');

        $errors = array_values(array_filter([
            UserInputValidator::password($password),
            $password !== $confirmPassword ? 'Passwords do not match.' : null
        ]));

        if(!empty($errors)) {
            $this->sessionManager->setFlash('error', $errors);
            $this->redirect('reset-password?token=' . urlencode($token));
            return;
        }

        try {
            $this->rateLimiter->attempt('reset_ip', $this->rateLimiter->clientIp());
            $this->passwordService->resetPassword($token, $password);
        } catch(TooManyRequestsException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
            $this->redirect('reset-password?token=' . urlencode($token));
            return;
        } catch(AuthException $e) {
            if($e->getCode() === AuthException::SAME_PASSWORD) {
                $this->sessionManager->setFlash('error', $e->getMessage());
                $this->redirect('reset-password?token=' . urlencode($token));
                return;
            }

            $this->sessionManager->setFlash('error', 'This reset link is invalid or has expired. Request a new one.');
            $this->redirect('forgot-password');
            return;
        }

        $this->sessionManager->setFlash('success', 'Password updated. You can now log in.');
        $this->redirect('login');
    }



    public function googleRedirect(array $vars) : void {
        $this->redirectIfLoggedIn();
        $client = $this->googleAuthService->client();
        $url = $client->getAuthorizationUrl(['prompt' => 'select_account']);
        $this->sessionManager->setOauthState($client->getState());
        header('Location: ' . $url);
        exit;
    }

    public function googleCallback(array $vars) : void {
        $this->redirectIfLoggedIn();
        $expected = $this->sessionManager->pullOauthState();
        $state = $this->query('state');
        $code = $this->query('code');

        $result = null;
        if($expected !== '' && hash_equals($expected, $state) && $code !== '') {
            try {
                $result = $this->googleAuthService->authenticate($code);
            } catch(\Throwable $e) {
                error_log('Google login failed: ' . $e);
            }
        }

        if($result === null) {
            $this->sessionManager->setFlash('error', 'Google login failed. Please try again.');
            $this->redirect('login');
            return;
        }

        [$user, $isNew] = $result;
        
        $this->authSession->createSessionForUser($user, true);
        $this->adoptGuestProgress($user->getId());

        if($isNew) {
            $this->sessionManager->setFlash('success', 'Account created! You can change your username from your profile page.');
        }

        $this->redirect($this->sessionManager->pullIntendedUrl() ?? '');
    }



    private function renderAuthForm(string $view, string $title,  array $data = [], array $css = ['auth.css'], array $js = ['formHandler.js']) : void {
        $this->render("auth/{$view}", [
            ...$data,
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

    private function passwordRules() : array {
        return [
            'passwordMin' => UserInputValidator::PASSWORD_MIN_LENGTH,
            'passwordMax' => UserInputValidator::PASSWORD_MAX_LENGTH
        ];
    }
}