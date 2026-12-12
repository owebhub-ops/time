<?php /** @var array $errors */ /** @var array $old */ /** @var array $flash */ ?>
<section class="section auth-section"><div class="container narrow-container">
    <div class="card auth-card">
        <h1 class="page-title auth-title">Create account</h1>
        <p class="page-lead small">Free forever for the core tools. We’ll email a verification link.</p>
        <?php foreach (($flash ?? []) as $t => $m): ?><div class="alert alert-<?= e($t === 'error' ? 'danger' : $t) ?>"><?= e((string) $m) ?></div><?php endforeach; ?>
        <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="<?= base_url('register') ?>" class="auth-form">
            <?= csrf_field() ?>
            <div class="form-row"><label class="form-label" for="name">Name</label>
                <input type="text" id="name" name="name" class="form-input" value="<?= e($old['name'] ?? '') ?>" required autocomplete="name"></div>
            <div class="form-row"><label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-input" value="<?= e($old['email'] ?? '') ?>" required autocomplete="email"></div>
            <div class="form-row"><label class="form-label" for="password">Password (10+ characters)</label>
                <input type="password" id="password" name="password" class="form-input" required minlength="10" autocomplete="new-password"></div>
            <div class="form-row"><label class="form-label" for="password_confirmation">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" required autocomplete="new-password"></div>
            <button type="submit" class="btn btn-primary btn-block">Create account</button>
        </form>
        <p class="form-note">Already registered? <a href="<?= base_url('login') ?>">Log in</a></p>
    </div>
</div></section>
