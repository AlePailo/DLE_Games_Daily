<?php declare(strict_types = 1);

namespace App\Core;

use App\Controller\Web\ErrorController;
use App\Exception\CsrfException;
use App\Exception\MethodNotAllowedException;
use App\Exception\NotFoundException;
use App\Exception\TooManyRequestsException;
use App\Exception\UnauthenticatedException;
use App\Service\AuthSession;
use App\Service\RateLimiter;

class Application {
    public static function run() : void {
        $dotenv = Environment::load(BASE_PATH);
        $dotenv->required(['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_CHARSET', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM', 'MAIL_FROM_NAME', 'APP_URL']);
        
        self::registerErrorHandlers();

        $container = ContainerFactory::build();

        $authSession = $container->get(AuthSession::class);
        $currentUser = $authSession->attemptAutoLogin();

        $routes = require BASE_PATH . 'config/Routes.php';
        $dispatcher = \FastRoute\simpleDispatcher($routes);

        $router = new Router($container, $dispatcher, $container->get(SessionManager::class), $container->get(RateLimiter::class));
        
        try {
            $router->dispatch($currentUser !== null);
        } catch(UnauthenticatedException) {
            if(self::isApiRequest()) {
                self::respondJsonError(401, 'Authentication required');
            } else {
                $session = $container->get(SessionManager::class);
                if($_SERVER['REQUEST_METHOD'] === 'GET') {
                    $session->setIntendedUrl(substr($_SERVER['REQUEST_URI'], strlen(BASE_URL)));
                }
                $session->setFlash('info', 'Please log in to continue.');
                self::redirect(BASE_URL . '/login');
            }
        } catch(NotFoundException) {
            if(self::isApiRequest()) {
                self::respondJsonError(404, 'Not Found');
            } else {
                $container->get(ErrorController::class)->notFound();
            }
        } catch(MethodNotAllowedException $e) {
            if(self::isApiRequest()) {
                header('Allow: ' . implode(', ', $e->getAllowedMethods()));
                self::respondJsonError(405, 'Method not allowed');
            } else {
                $container->get(ErrorController::class)->notFound();
            }
        } catch(CsrfException) {
            if(self::isApiRequest()) {
                self::respondJsonError(403, 'Invalid CSRF token');
            } else {
                $container->get(SessionManager::class)->setFlash('error', 'Invalid or expired session. Try again.');
                self::redirect(BASE_URL . '/');
            }
        } catch(TooManyRequestsException $e) {
            if(self::isApiRequest()) {
                header('Retry-After: ' . $e->getRetryAfter());
                self::respondJsonError(429, $e->getMessage());
            } else {
                $container->get(SessionManager::class)->setFlash('error', $e->getMessage());

                $path = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
                self::redirect(str_starts_with($path, '/') && !str_starts_with($path, '//') ? $path : BASE_URL . '/');
            }
        }
    }

    /* ----- Handles errors and exceptions that are not handled already somewhere else ----- */
    private static function registerErrorHandlers() : void {
        $isDev = ($_ENV['APP_ENV'] ?? 'production') === 'development';

        set_exception_handler(function (\Throwable $e) use ($isDev) {
            error_log((string) $e);
            http_response_code(500);

            if (self::isApiRequest()) {
                self::respondJsonError(500, $isDev ? $e->getMessage() : 'Internal server error');
                return;
            }

            if ($isDev) {
                echo '<pre>' . htmlspecialchars($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
                return;
            }

            require BASE_PATH . 'templates/errors/500.php';
        });

        //Converts PHP errors in Exceptions
        set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) {
            if (!(error_reporting() & $errno)) {
                return false;
            }
            throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
        });
    }

    private static function isApiRequest() : bool {
        return str_contains((string) strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), '/api/');
    }

    private static function respondJsonError(int $status, string $message) : void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }

    private static function redirect(string $url) : never {
        header('Location: ' . $url);
        exit;
    }
}