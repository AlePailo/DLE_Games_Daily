<?php declare(strict_types = 1);

namespace App\Controller\Api;

use App\Controller\ApiController;
use App\Core\SessionManager;
use App\Model\Repository\IFranchiseRepository;
use App\Model\Repository\IUserFavouritesRepository;

class FavouriteApiController extends ApiController {
    public function __construct(
        private IUserFavouritesRepository $userFavourites,
        private IFranchiseRepository $franchiseRepository,
        protected SessionManager $sessionManager
    ) {
        parent::__construct($sessionManager);
    }

    public function set(array $vars) : void {
        $userId = $this->sessionManager->getUserId();

        $body = $this->getJsonBody();
        $franchiseId = (int)($body['franchise_id'] ?? 0);
        $favourite = $body['favourite'] ?? null;

        if($franchiseId <= 0 || !is_bool($favourite)) {
            $this->respondWithError('Invalid request', 400);
            return;
        }

        if($favourite) {
            if(!$this->franchiseRepository->exists($franchiseId)) {
                $this->respondWithError('Franchise not found', 404);
                return;
            }

            $this->userFavourites->add($userId, $franchiseId);
        } else {
            $this->userFavourites->remove($userId, $franchiseId);        
        }

        $this->renderJson([
            'success' => true,
            'is_favourite' => $favourite
        ]);
    }
}