<?php declare(strict_types = 1);

namespace App\Controller;

use App\Core\SessionManager;

abstract class BaseController {
    public function __construct(
        protected SessionManager $sessionManager
    ) {}

    // $_POST is '' if absent or not text
    protected function post(string $key) : string {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    protected function query(string $key, string $default = '') : string {
        $value = $_GET[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }
}