<?php
$csrfToken = isset($csrfToken) && is_string($csrfToken) ? $csrfToken : '';
?>
<main class="admin-users-page">
    <div class="admin-users-page__head">
        <div>
            <p class="eyebrow"><?= $this->e($this->t('admin.eyebrow')) ?></p>
            <h1><?= $this->e($this->t('admin.title')) ?></h1>
            <p class="admin-users-page__lead">
                <?= $this->e($this->t('admin.lead')) ?>
            </p>
        </div>
        <a class="button button--ghost" href="/"><?= $this->e($this->t('admin.back')) ?></a>
    </div>

    <section
        class="admin-users"
        data-users-panel
        data-endpoint="/api/users"
        data-csrf-token="<?= $this->e($csrfToken) ?>"
        aria-labelledby="users-list-title"
    >
        <div class="admin-users__toolbar">
            <div>
                <h2 id="users-list-title"><?= $this->e($this->t('admin.list_title')) ?></h2>
                <p class="admin-users__status" data-users-status role="status" aria-live="polite">
                    <?= $this->e($this->t('admin.loading')) ?>
                </p>
            </div>
            <button class="button button--ghost" type="button" data-users-refresh>
                <?= $this->e($this->t('admin.refresh')) ?>
            </button>
        </div>

        <div class="admin-users__create">
            <div class="admin-users__create-head">
                <h3 id="create-user-title"><?= $this->e($this->t('admin.create_title')) ?></h3>
                <p class="admin-users__hint">
                    <?= $this->e($this->t('admin.create_hint')) ?>
                </p>
            </div>

            <form class="user-create" data-user-create aria-labelledby="create-user-title">
                <div class="user-create__grid">
                    <div class="field">
                        <label for="create-user-name"><?= $this->e($this->t('admin.name')) ?></label>
                        <input
                            id="create-user-name"
                            name="name"
                            type="text"
                            required
                            minlength="3"
                            maxlength="80"
                            autocomplete="off"
                        >
                    </div>

                    <div class="field">
                        <label for="create-user-email"><?= $this->e($this->t('admin.email')) ?></label>
                        <input
                            id="create-user-email"
                            name="email"
                            type="email"
                            required
                            maxlength="254"
                            autocomplete="off"
                        >
                    </div>

                    <div class="field">
                        <label for="create-user-role"><?= $this->e($this->t('admin.role')) ?></label>
                        <select id="create-user-role" name="role">
                            <option value="student"><?= $this->e($this->t('admin.role.student')) ?></option>
                            <option value="tutor"><?= $this->e($this->t('admin.role.tutor')) ?></option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="create-user-password"><?= $this->e($this->t('admin.password')) ?></label>
                        <input
                            id="create-user-password"
                            name="password"
                            type="password"
                            required
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            aria-describedby="create-user-password-hint"
                        >
                        <p class="field-hint" id="create-user-password-hint">
                            <?= $this->e($this->t('admin.password_hint')) ?>
                        </p>
                    </div>

                    <div class="field">
                        <label for="create-user-password-confirm"><?= $this->e($this->t('admin.password_confirm')) ?></label>
                        <input
                            id="create-user-password-confirm"
                            name="password_confirm"
                            type="password"
                            required
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <p
                    class="user-create__feedback"
                    data-user-create-feedback
                    role="status"
                    aria-live="polite"
                    tabindex="-1"
                ></p>

                <div class="user-create__actions">
                    <button class="button button--primary" type="submit" data-user-create-submit>
                        <?= $this->e($this->t('admin.submit')) ?>
                    </button>
                </div>
            </form>
        </div>

        <div class="admin-users__list" data-users-list aria-live="polite"></div>
    </section>
</main>
