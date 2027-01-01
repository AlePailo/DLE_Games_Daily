<?php declare(strict_types = 1);

namespace App\Model\Repository;

interface IFriendshipRepository {
    public function lockUsers(int $a, int $b) : void;
    public function findBetween(int $a, int $b) : ?array;
    public function create(int $senderId, int $receiverId) : void;
    public function accept(int $senderId, int $receiverId) : bool;
    public function deleteBetween(int $a, int $b) : void;
    public function findFriends(int $userId) : array;
    public function findIncoming(int $userId) : array;
    public function findOutgoing(int $userId) : array;
    public function searchUsers(int $userId, string $prefix) : array;
}