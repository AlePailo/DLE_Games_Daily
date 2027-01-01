<?php declare(strict_types = 1);

namespace App\Controller\Api;

use App\Controller\ApiController;
use App\Core\SessionManager;
use App\Exception\FriendException;
use App\Service\FriendService;

class FriendApiController extends ApiController {
    public function __construct(
        SessionManager $sessionManager,
        private FriendService $friendService
    ) {
        parent::__construct($sessionManager);
    }

    public function search(array $vars) : void {
        $results = $this->friendService->search($this->sessionManager->getUserId(), $this->query('q'));
        $this->renderJson(['success' => true, 'results' => $results]);
    }

    public function add(array $vars) : void {
        $username = $this->getJsonBody()['username'] ?? null;
        if(!is_string($username) || $username === '') {
            $this->respondWithError('Invalid request', 400);
            return;
        }

        try {
            $accepted = $this->friendService->sendRequest($this->sessionManager->getUserId(), $username);
        } catch(FriendException $e) {
            $this->respondWithError($e->getMessage(), 409);
            return;
        }

        $this->renderJson(['success' => true, 'relation' => $accepted ? 'friends' : 'sent']);
    }
}
