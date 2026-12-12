<?php /** @var array $errors */ /** @var array $old */ /** @var array $flash */ ?>
<section class="section auth-section"><div class="container narrow-container">
    <div class="card auth-card">
        <h1 class="page-title auth-title">Log in</h1>
        <p class="page-lead small">Optional — everything works as a guest. An account syncs your clocks and plans.</p>
        <?php foreach (($flash ?? []) as $t => $m): ?><div class="alert alert-<?= e($t === 'error' ? 'danger' : $t) ?>"><?= e((string) $m) ?></div><?php endforeach; ?>
        <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="<?= base_url('login') ?>" class="auth-form">
            <?= csrf_field() ?>
            <div class="form-row"><label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-input" value="<?= e($old['email'] ?? '') ?>" required autocomplete="email"></div>
            <div class="form-row"><label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" required autocomplete="current-password"></div>
            <label class="checkbox-row"><input type="checkbox" name="remember" value="1"> Remember me</label>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>
        <p class="form-note"><a href="<?= base_url('forgot-password') ?>">Forgot password?</a> · No account? <a href="<?= base_url('register') ?>">Create one</a></p>
    </div>
</div></section>
