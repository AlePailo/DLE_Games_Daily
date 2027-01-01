<?php declare(strict_types = 1);

namespace App\Service;

use App\Core\Transaction;
use App\Exception\FriendException;
use App\Model\Repository\IFriendshipRepository;
use App\Model\Repository\IUserRepository;

class FriendService {
    public function __construct(
        private IFriendshipRepository $friendshipRepository,
        private IUserRepository $userRepository,
        private Transaction $transaction
    ) {}

    // Returns true if the two are now friends, false if a request was sent
    public function sendRequest(int $userId, string $username) : bool {
        $target = $this->userRepository->findByUsername($username);
        if($target === null || !$target->isVerified()) throw new FriendException('User not found.');
        $targetId = $target->getId();
        if($targetId === $userId) throw new FriendException('You cannot add yourself.');

        return $this->transaction->run(function() use($userId, $targetId) {
            $this->friendshipRepository->lockUsers($userId, $targetId);
            $existing = $this->friendshipRepository->findBetween($userId, $targetId);

            if($existing === null) {
                $this->friendshipRepository->create($userId, $targetId);
                return false;
            }

            if($existing['status'] === 'pending' && (int) $existing['receiver_id'] === $userId) {
                return $this->friendshipRepository->accept($targetId, $userId);
            }

            throw new FriendException('Request already sent or already friends.');
        });
    }


    public function accept(int $userId, int $senderId) : void {
        if(!$this->friendshipRepository->accept($senderId, $userId)) throw new FriendException('Request not found.');
    }

    public function remove(int $userId, int $otherId) : void {
        $this->friendshipRepository->deleteBetween($userId, $otherId);
    }

    public function overview(int $userId) : array {
        return [
            'friends'   => $this->friendshipRepository->findFriends($userId),
            'incoming'  => $this->friendshipRepository->findIncoming($userId),
            'outgoing'  => $this->friendshipRepository->findOutgoing($userId)
        ];
    }

    public function search(int $userId, string $query) : array {
        $query = trim($query);
        if(strlen($query) < 3) return [];
        return $this->friendshipRepository->searchUsers($userId, $query);
    }
}