<?php
$errors = isset($errors) && is_array($errors) ? $errors : [];
$email = isset($email) && is_string($email) ? $email : '';
$notice = isset($notice) && is_string($notice) ? $notice : null;
$csrfToken = isset($csrfToken) && is_string($csrfToken) ? $csrfToken : '';
$hasErrors = $errors !== [];
$locked = isset($locked) && $locked === true;
?>
<main class="auth-page">
    <div class="auth-shell">
        <section class="auth-card" aria-labelledby="login-title">
            <p class="eyebrow"><?= $this->e($this->t('login.eyebrow')) ?></p>
            <h1 id="login-title"><?= $this->e($this->t('login.title')) ?></h1>
            <p class="auth-card__intro">
                <?= $this->e($this->t('login.intro')) ?>
            </p>

            <?php if ($notice !== null): ?>
                <div class="auth-notice" role="status">
                    <strong><?= $this->e($this->t('login.notice_ready')) ?></strong>
                    <?= $this->e($notice) ?>
                </div>
            <?php endif; ?>

            <?php if ($locked && !$hasErrors): ?>
                <div class="form-alert" id="login-locked" role="alert" tabindex="-1">
                    <h2><?= $this->e($this->t('login.locked_title')) ?></h2>
                    <p><?= $this->e($this->t('login.locked_text')) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($hasErrors): ?>
                <div class="form-alert" id="login-errors" role="alert" tabindex="-1">
                    <h2><?= $this->e($locked ? $this->t('login.locked_title') : $this->t('login.error_title')) ?></h2>
                    <ul>
                        <?php foreach ($errors as $message): ?>
                            <li><?= $this->e((string) $message) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form
                class="auth-form"
                action="/login"
                method="post"
                data-validate="login"
                novalidate
                <?= $hasErrors ? 'aria-describedby="login-errors"' : '' ?>
                <?= $locked ? 'data-locked="true"' : '' ?>
            >
                <input type="hidden" name="csrf_token" value="<?= $this->e($csrfToken) ?>">

                <div class="field">
                    <label for="login-email"><?= $this->e($this->t('login.email')) ?></label>
                    <input
                        type="email"
                        id="login-email"
                        name="email"
                        value="<?= $this->e($email) ?>"
                        autocomplete="email"
                        inputmode="email"
                        maxlength="254"
                        required
                        <?= $locked ? 'disabled' : '' ?>
                        <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="login-email-error"' : '' ?>
                    >
                    <?php if (isset($errors['email'])): ?>
                        <p class="field-error" id="login-email-error"><?= $this->e($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="login-password"><?= $this->e($this->t('login.password')) ?></label>
                    <input
                        type="password"
                        id="login-password"
                        name="password"
                        autocomplete="current-password"
                        maxlength="72"
                        required
                        <?= $locked ? 'disabled' : '' ?>
                        <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="login-password-error"' : '' ?>
                    >
                    <?php if (isset($errors['password'])): ?>
                        <p class="field-error" id="login-password-error"><?= $this->e($errors['password']) ?></p>
                    <?php endif; ?>
                </div>

                <button class="button button--primary auth-form__submit" type="submit" <?= $locked ? 'disabled' : '' ?>>
                    <?= $this->e($this->t('login.submit')) ?>
                </button>
            </form>

            <p class="auth-switch">
                <?= $this->e($this->t('login.no_account')) ?>
                <a href="/register"><?= $this->e($this->t('login.register_link')) ?></a>
            </p>

            <p class="auth-stage-note">
                <?= $this->e($this->t('login.stage_note')) ?>
            </p>
        </section>

        <aside class="auth-aside" aria-labelledby="login-aside-title">
            <p class="eyebrow">MaturaKorki</p>
            <h2 id="login-aside-title"><?= $this->e($this->t('login.aside_title')) ?></h2>
            <p>
                <?= $this->e($this->t('login.aside_text')) ?>
            </p>
            <ul class="auth-benefits">
                <li><?= $this->e($this->t('login.benefit.1')) ?></li>
                <li><?= $this->e($this->t('login.benefit.2')) ?></li>
                <li><?= $this->e($this->t('login.benefit.3')) ?></li>
            </ul>
            <p class="auth-aside__note">
                <?= $this->e($this->t('login.aside_note')) ?> <a href="/tutors"><?= $this->e($this->t('login.aside_link')) ?></a>.
            </p>
        </aside>
    </div>
</main>
