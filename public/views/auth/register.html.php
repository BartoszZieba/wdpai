<?php
$errors = isset($errors) && is_array($errors) ? $errors : [];
$name = isset($name) && is_string($name) ? $name : '';
$email = isset($email) && is_string($email) ? $email : '';
$role = isset($role) && is_string($role) ? $role : 'student';
$roles = isset($roles) && is_array($roles) ? $roles : ['student' => 'register.role.student', 'tutor' => 'register.role.tutor'];
$consent = isset($consent) && $consent === true;
$notice = isset($notice) && is_string($notice) ? $notice : null;
$csrfToken = isset($csrfToken) && is_string($csrfToken) ? $csrfToken : '';
$hasErrors = $errors !== [];
$roleDescriptionKeys = [
    'student' => 'register.role_desc.student',
    'tutor' => 'register.role_desc.tutor',
];
?>
<main class="auth-page">
    <div class="auth-shell">
        <section class="auth-card" aria-labelledby="register-title">
            <p class="eyebrow"><?= $this->e($this->t('register.eyebrow')) ?></p>
            <h1 id="register-title"><?= $this->e($this->t('register.title')) ?></h1>
            <p class="auth-card__intro">
                <?= $this->e($this->t('register.intro')) ?>
            </p>

            <?php if ($notice !== null): ?>
                <div class="auth-notice" role="status">
                    <strong><?= $this->e($this->t('register.notice_ready')) ?></strong>
                    <?= $this->e($notice) ?>
                </div>
            <?php endif; ?>

            <?php if ($hasErrors): ?>
                <div class="form-alert" id="register-errors" role="alert" tabindex="-1">
                    <h2><?= $this->e($this->t('register.error_title')) ?></h2>
                    <ul>
                        <?php foreach ($errors as $message): ?>
                            <li><?= $this->e((string) $message) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form
                class="auth-form"
                action="/register"
                method="post"
                data-validate="register"
                novalidate
                <?= $hasErrors ? 'aria-describedby="register-errors"' : '' ?>
            >
                <input type="hidden" name="csrf_token" value="<?= $this->e($csrfToken) ?>">

                <div class="field">
                    <label for="register-name"><?= $this->e($this->t('register.name')) ?></label>
                    <input
                        type="text"
                        id="register-name"
                        name="name"
                        value="<?= $this->e($name) ?>"
                        autocomplete="name"
                        minlength="3"
                        maxlength="80"
                        required
                        <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="register-name-error"' : '' ?>
                    >
                    <?php if (isset($errors['name'])): ?>
                        <p class="field-error" id="register-name-error"><?= $this->e($errors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="register-email"><?= $this->e($this->t('register.email')) ?></label>
                    <input
                        type="email"
                        id="register-email"
                        name="email"
                        value="<?= $this->e($email) ?>"
                        autocomplete="email"
                        inputmode="email"
                        maxlength="254"
                        required
                        <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="register-email-error"' : '' ?>
                    >
                    <?php if (isset($errors['email'])): ?>
                        <p class="field-error" id="register-email-error"><?= $this->e($errors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="auth-form__row">
                    <div class="field">
                        <label for="register-password"><?= $this->e($this->t('register.password')) ?></label>
                        <input
                            type="password"
                            id="register-password"
                            name="password"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required
                            <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="register-password-error"' : '' ?>
                        >
                        <?php if (isset($errors['password'])): ?>
                            <p class="field-error" id="register-password-error"><?= $this->e($errors['password']) ?></p>
                        <?php else: ?>
                            <p class="field-hint"><?= $this->e($this->t('register.password_hint')) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="register-password-confirm"><?= $this->e($this->t('register.password_confirm')) ?></label>
                        <input
                            type="password"
                            id="register-password-confirm"
                            name="password_confirm"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required
                            <?= isset($errors['password_confirm']) ? 'aria-invalid="true" aria-describedby="register-password-confirm-error"' : '' ?>
                        >
                        <?php if (isset($errors['password_confirm'])): ?>
                            <p class="field-error" id="register-password-confirm-error"><?= $this->e($errors['password_confirm']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <fieldset class="auth-roles" <?= isset($errors['role']) ? 'aria-describedby="register-role-error"' : '' ?>>
                    <legend><?= $this->e($this->t('register.role_legend')) ?></legend>
                    <?php foreach ($roles as $value => $labelKey): ?>
                        <label class="role-option" for="role-<?= $this->e((string) $value) ?>">
                            <input
                                type="radio"
                                id="role-<?= $this->e((string) $value) ?>"
                                name="role"
                                value="<?= $this->e((string) $value) ?>"
                                <?= $role === $value ? 'checked' : '' ?>
                                required
                            >
                            <span>
                                <strong><?= $this->e($this->t((string) $labelKey)) ?></strong>
                                <small><?= $this->e($this->t($roleDescriptionKeys[$value] ?? '')) ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                    <?php if (isset($errors['role'])): ?>
                        <p class="field-error" id="register-role-error"><?= $this->e($errors['role']) ?></p>
                    <?php endif; ?>
                </fieldset>

                <div class="checkbox-field">
                    <input
                        type="checkbox"
                        id="register-consent"
                        name="consent"
                        value="1"
                        <?= $consent ? 'checked' : '' ?>
                        required
                        <?= isset($errors['consent']) ? 'aria-invalid="true" aria-describedby="register-consent-error"' : '' ?>
                    >
                    <label for="register-consent">
                        <?= $this->e($this->t('register.consent')) ?>
                    </label>
                </div>
                <?php if (isset($errors['consent'])): ?>
                    <p class="field-error" id="register-consent-error"><?= $this->e($errors['consent']) ?></p>
                <?php endif; ?>

                <button class="button button--primary auth-form__submit" type="submit">
                    <?= $this->e($this->t('register.submit')) ?>
                </button>
            </form>

            <p class="auth-switch">
                <?= $this->e($this->t('register.have_account')) ?>
                <a href="/login"><?= $this->e($this->t('register.login_link')) ?></a>
            </p>

            <p class="auth-stage-note">
                <?= $this->e($this->t('register.stage_note')) ?>
            </p>
        </section>

        <aside class="auth-aside" aria-labelledby="register-aside-title">
            <p class="eyebrow">MaturaKorki</p>
            <h2 id="register-aside-title"><?= $this->e($this->t('register.aside_title')) ?></h2>
            <p>
                <?= $this->e($this->t('register.aside_text')) ?>
            </p>
            <ul class="auth-benefits">
                <li><?= $this->e($this->t('register.benefit.1')) ?></li>
                <li><?= $this->e($this->t('register.benefit.2')) ?></li>
                <li><?= $this->e($this->t('register.benefit.3')) ?></li>
            </ul>
            <p class="auth-aside__note">
                <?= $this->e($this->t('register.aside_note')) ?> <a href="/register?role=tutor"><?= $this->e($this->t('register.aside_link')) ?></a>.
            </p>
        </aside>
    </div>
</main>
