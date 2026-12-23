<?php declare(strict_types = 1);

namespace App\Service;

use App\Exception\TooManyRequestsException;
use App\Model\Repository\IRateLimitRepository;

class RateLimiter {
    public function __construct(
        private IRateLimitRepository $rateLimitRepository,
        private array $rules
    ) {}

    public function check(string $rule, string $subject) : void {
        ['limit' => $limit, 'window' => $window] = $this->rules[$rule]
            ?? throw new \InvalidArgumentException("Unknown rate limit rule: {$rule}");

        $now = new \DateTimeImmutable();
        $status = $this->rateLimitRepository->status($this->key($rule, $subject), $now->modify("-{$window} seconds"));

        if($status['count'] >= $limit) {
            $retryAfter = $status['oldest']->getTimeStamp() + $window - $now->getTimestamp();
            error_log("Rate limit hit: {$rule}");

            throw new TooManyRequestsException(max(1, $retryAfter));
        }
    }

    public function hit(string $rule, string $subject) : void {
        $this->rateLimitRepository->record($this->key($rule, $subject), new \DateTimeImmutable());

        // Cleanup on 1% of the writes
        if(random_int(1, 100) === 1) {
            $this->rateLimitRepository->purgeOlderThan(new \DateTimeImmutable('-1 day'));
        }
    }

    public function clear(string $rule, string $subject) : void {
        $this->rateLimitRepository->clear($this->key($rule, $subject));
    }

    public function attempt(string $rule, string $subject) : void {
        $this->check($rule, $subject);
        $this->hit($rule, $subject);
    }

    public function clientIp() : string {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        // IPv6: one user usually controls a whole /64
        if(str_contains($ip, ':') && ($packed = inet_pton($ip)) !== false) {
            return bin2hex(substr($packed, 0, 8)) . '::/64';
        }

        return $ip;
    }

    // Hashed: neither emails nor IPs are stored in clear
    private function key(string $rule, string $subject) : string {
        return hash('sha256', $rule . '|' . mb_strtolower(trim($subject)));
    }
}