<?php
/**
 * @var string $tab
 * @var array  $friends
 * @var array  $incoming
 * @var array  $outgoing
 * @var string $csrfToken
 */

$userRow = function(array $user, array $actions) use ($csrfToken, $tab) : void {
    $avatar = !empty($user['user_icon_url'])
        ? 'avatars/' . $user['user_icon_url']
        : 'default-avatar.svg';
    ?>
    <li class="friend-row">
        <img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($avatar) ?>" alt="" class="friend-avatar">
        <span class="friend-name"><?= htmlspecialchars($user['username']) ?></span>
        <?php foreach($actions as [$path, $label, $class, $confirm]): ?>
            <form method="POST" action="<?= BASE_URL ?>/friends/<?= $path ?>"
                <?php if($confirm): ?>data-confirm="<?= htmlspecialchars("Remove {$user['username']} from your friends?") ?>"<?php endif; ?>>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <button type="submit" class="btn <?= $class ?>"><?= $label ?></button>
            </form>
        <?php endforeach; ?>
    </li>
    <?php
};

$tabs = ['friends' => 'Friends', 'pending' => 'Pending', 'add' => 'Add friend'];
?>

<div class="friends-container f-col-container">
    <h1>Friends</h1>

    <nav class="friends-tabs" aria-label="Friends sections">
        <?php foreach($tabs as $key => $label): ?>
            <a href="<?= BASE_URL ?>/friends?tab=<?= $key ?>" <?= $tab === $key ? 'class="active" aria-current="page"' : '' ?>>
                <?= $label ?>
                <?php if($key === 'pending' && $incoming): ?>
                    <span class="friends-badge"><?= count($incoming) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <section class="section-card friends-panel">
        <?php if($tab === 'friends'): ?>
            <?php if(!$friends): ?>
                <p class="friends-empty">No friends yet.</p>
            <?php endif; ?>
            <ul class="friends-list">
                <?php foreach($friends as $user) $userRow($user, [['remove', 'Remove', 'btn-ghost', true]]); ?>
            </ul>

        <?php elseif($tab === 'pending'): ?>
            <h2>Incoming (<?= count($incoming) ?>)</h2>
            <ul class="friends-list">
                <?php foreach($incoming as $user) $userRow($user, [
                    ['accept', 'Accept', 'btn-primary', false],
                    ['remove', 'Reject', 'btn-ghost', false]
                ]); ?>
            </ul>

            <h2>Sent (<?= count($outgoing) ?>)</h2>
            <ul class="friends-list">
                <?php foreach($outgoing as $user) $userRow($user, [['remove', 'Cancel', 'btn-ghost', false]]); ?>
            </ul>

        <?php else: ?>
            <label for="friend-search" class="sr-only">Search by username</label>
            <input type="search" id="friend-search" class="friend-search" maxlength="20"
                   placeholder="Type at least 3 characters of a username" autocomplete="off">
            <p class="friends-empty" id="friend-search-status" role="status"></p>
            <ul class="friends-list" id="friend-results"></ul>
        <?php endif; ?>
    </section>
</div>
