<?php declare(strict_types = 1);

namespace App\Model\Repository;

interface IRateLimitRepository {
    public function status(string $keyHash, \DateTimeImmutable $since) : array;
    public function record(string $keyHash, \DateTimeImmutable $at) : void;
    public function clear(string $keyHash) : void;
    public function purgeOlderThan(\DateTimeImmutable $before) : void;
}