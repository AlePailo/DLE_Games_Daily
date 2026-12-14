<?php declare(strict_types = 1);

namespace App\Exception;

class MethodNotAllowedException extends \RuntimeException {
    public function __construct(private array $allowedMethods) {
        parent::__construct('Method not allowed');
    }

    public function getAllowedMethods() : array {
        return $this->allowedMethods;
    }
}