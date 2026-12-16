<?php
/**
 * @var string $csrfToken
 * @var array $old
 */
?>
<div class="auth-wrapper">
    <section class="form-container">
        <h1>Forgot your password?</h1>
        <p>Enter your email and we will send you a link to choose a new one.</p>
        <form action="<?= BASE_URL ?>/forgot-password" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required aria-required="true" data-rules="required|email">
            </div>
            <button type="submit" class="btn-auth">Send reset link</button>
        </form>
        <p class="auth-footer"><a href="<?= BASE_URL ?>/login">Back to login</a></p>
    </section>
</div>