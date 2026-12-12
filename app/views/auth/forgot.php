<?php /** @var array $errors */ /** @var array $flash */ ?>
<section class="section auth-section"><div class="container narrow-container">
    <div class="card auth-card">
        <h1 class="page-title auth-title">Forgot password</h1>
        <p class="page-lead small">We’ll email a one-time reset link (valid for one hour).</p>
        <?php foreach (($flash ?? []) as $t => $m): ?><div class="alert alert-<?= e($t === 'error' ? 'danger' : $t) ?>"><?= e((string) $m) ?></div><?php endforeach; ?>
        <?php if (!empty($errors)): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="<?= base_url('forgot-password') ?>" class="auth-form">
            <?= csrf_field() ?>
            <div class="form-row"><label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-input" required autocomplete="email"></div>
            <button type="submit" class="btn btn-primary btn-block">Email reset link</button>
        </form>
        <p class="form-note"><a href="<?= base_url('login') ?>">Back to log in</a></p>
    </div>
</div></section>
