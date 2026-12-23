<?php declare(strict_types = 1);

namespace App\Core;

use App\Exception\NotFoundException;
use App\Exception\UnauthenticatedException;
use FastRoute\Dispatcher;
use Psr\Container\ContainerInterface;
use App\Core\SessionManager;
use App\Exception\CsrfException;
use App\Exception\MethodNotAllowedException;
use App\Service\RateLimiter;

class Router {
    private string $basePath;
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private ContainerInterface $container,
        private Dispatcher $dispatcher,
        private SessionManager $sessionManager,
        private RateLimiter $rateLimiter
    ) {
        $this->basePath = $_ENV['APP_BASE_PATH'] ?? '/';
    }

    public function dispatch(bool $isAuthenticated) : void {
        // URI
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = $this->resolveUri();

        $routeInfo = $this->dispatcher->dispatch($method, $uri);

        switch ($routeInfo[0]) {
            case Dispatcher::NOT_FOUND:
                throw new NotFoundException('Route not found');

            case Dispatcher::METHOD_NOT_ALLOWED:
                throw new MethodNotAllowedException($routeInfo[1]);

            case Dispatcher::FOUND:
                [$controllerClass, $action] = $routeInfo[1];
                $options = $routeInfo[1];
                $vars = $routeInfo[2];

                if(($options['auth'] ?? false) && !$isAuthenticated) {
                    throw new UnauthenticatedException('Authentication required.');
                }

                $needsCsrf = !in_array($method, self::SAFE_METHODS, true);
                if($needsCsrf && !$this->sessionManager->isValidCsrfToken($this->submittedCsrfToken())) {
                    throw new CsrfException('Invalid CSRF token.');
                }

                if(isset($options['throttle'])) {
                    $this->rateLimiter->attempt($options['throttle'], $this->rateLimiter->clientIp());
                }

                $controller = $this->container->get($controllerClass);
                $controller->$action($vars);
                break;
        }
    }

    private function submittedCsrfToken() : string {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return is_string($token) ? $token : '';
    }

    private function resolveUri() : string {
        $uri = $_SERVER['REQUEST_URI'];

        // Remove GET parameters
        $uri = strtok($uri, '?');

        // Decode special characters
        $uri = rawurldecode($uri);

        if(BASE_URL !== '') {
            if($uri !== BASE_URL && !str_starts_with($uri, BASE_URL . '/')) {
                throw new NotFoundException('Outside the application folder');
            }

            $uri = substr($uri, strlen(BASE_URL));
        }

        // Make sure Uri starts with just one '/'
        $uri = '/' . ltrim($uri, '/');

        return $uri;
    }
}