<?php
/**
 * @var string $csrfToken
 * @var string $token
 * @var int $passwordMin
 * @var int $passwordMax
 */
?>
<div class="auth-wrapper">
    <section class="form-container">
        <h1>Choose a new password</h1>
        <form action="<?= BASE_URL ?>/reset-password" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <div class="form-group">
                <label for="password">New password</label>
                <input type="password" name="password" id="password" required
                    autocomplete="new-password" aria-describedby="password-hint"
                    data-rules="required|min:<?= $passwordMin ?>">
                <small id="password-hint">Between <?= $passwordMin ?> and <?= $passwordMax ?> characters.</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm password</label>
                <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password" required aria-required="true" data-rules="required|match:password">
            </div>
            <button type="submit" class="btn-auth">Update password</button>
        </form>
    </section>
</div>