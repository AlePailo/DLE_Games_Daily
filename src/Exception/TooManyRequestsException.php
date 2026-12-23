<?php declare(strict_types = 1);

namespace App\Exception;

class TooManyRequestsException extends \RuntimeException {
    public function __construct(private int $retryAfter) {
        $minutes = max(1, (int)ceil($retryAfter / 60));

        parent::__construct(sprintf('Too many attempts. Try again in %d minutes%s', $minutes, $minutes === 1 ? '' : 's'));
    }

    public function getRetryAfter() : int {
        return $this->retryAfter;
    }
}