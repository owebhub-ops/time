<?php /** @var string $token */ /** @var array $errors */ /** @var array $flash */ ?>
<section class="section auth-section"><div class="container narrow-container">
    <div class="card auth-card">
        <h1 class="page-title auth-title">Reset password</h1>
        <?php foreach (($flash ?? []) as $t => $m): ?><div class="alert alert-<?= e($t === 'error' ? 'danger' : $t) ?>"><?= e((string) $m) ?></div><?php endforeach; ?>
        <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="<?= base_url('reset/' . $token) ?>" class="auth-form">
            <?= csrf_field() ?>
            <div class="form-row"><label class="form-label" for="password">New password (10+ characters)</label>
                <input type="password" id="password" name="password" class="form-input" required minlength="10" autocomplete="new-password"></div>
            <div class="form-row"><label class="form-label" for="password_confirmation">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" required autocomplete="new-password"></div>
            <button type="submit" class="btn btn-primary btn-block">Set new password</button>
        </form>
    </div>
</div></section>
