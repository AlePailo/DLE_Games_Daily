<?php declare(strict_types = 1);

namespace App\Controller\Web;

use App\Controller\WebController;
use App\Core\SessionManager;
use App\Exception\FriendException;
use App\Service\FriendService;

class FriendController extends WebController {
    private const TABS = ['friends', 'pending', 'add'];

    public function __construct(
        SessionManager $sessionManager,
        private FriendService $friendService
    ) {
        parent::__construct($sessionManager);
    }

    public function index(array $vars) : void {
        $tab = $this->query('tab', 'friends');
        if(!in_array($tab, self::TABS, true)) $tab = 'friends';

        $this->render('friends', [
            'title' => 'Friends | DLE Games Daily',
            'tab' => $tab,
            ...$this->friendService->overview($this->sessionManager->getUserId()),
            'css' => ['friends.css'],
            'js' => ['friends.js']
        ]);
    }

    public function accept(array $vars) : void {
        try {
            $this->friendService->accept($this->sessionManager->getUserId(), (int) $this->post('user_id'));
            $this->sessionManager->setFlash('success', 'Friend request accepted.');
        } catch(FriendException $e) {
            $this->sessionManager->setFlash('error', $e->getMessage());
        }
        $this->redirect('friends?tab=pending');
    }

    // Reject, cancel and unfriend
    public function remove(array $vars) : void {
        $this->friendService->remove($this->sessionManager->getUserId(), (int) $this->post('user_id'));

        $tab = $this->post('tab') === 'pending' ? 'pending' : 'friends';
        $this->sessionManager->setFlash('success', 'Friend succesfully removed.');
        $this->redirect("friends?tab=$tab");
    }
}
