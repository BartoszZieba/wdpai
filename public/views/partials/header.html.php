<?php
$headerVariant = $headerVariant ?? 'public';
$isPublicHeader = $headerVariant === 'public';
$navVariant = $headerVariant === 'app' ? 'app' : ($headerVariant === 'minimal' ? 'minimal' : 'public');
$currentUser = $currentUser ?? null;
$isLoggedIn = is_array($currentUser);
$csrfToken = $csrfToken ?? '';
$isAdmin = $isLoggedIn && ($currentUser['role'] ?? '') === 'admin';
$accountUrl = $isAdmin ? '/admin/users' : '/dashboard';
?>
<header class="site-header<?= $headerVariant === 'minimal' ? ' site-header--minimal' : '' ?><?= $headerVariant === 'app' ? ' site-header--app' : '' ?>">
    <a class="site-logo" href="/">MaturaKorki</a>

    <?php if ($isPublicHeader): ?>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="visually-hidden" data-nav-toggle-label><?= $this->e($this->t('nav.open_menu')) ?></span>
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="22" height="22">
                <path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </button>
    <?php endif; ?>

    <?php require __DIR__ . '/nav.html.php'; ?>

    <div class="site-header__actions">
        <?php if ($isLoggedIn): ?>
            <a class="site-header__user" href="<?= $accountUrl ?>" aria-label="<?= $this->e($this->t('nav.account_label', ['name' => (string) $currentUser['name']])) ?>">
                <?php if (!empty($currentUser['avatar'])): ?>
                    <img class="avatar avatar--image" src="<?= $this->e((string) $currentUser['avatar']) ?>" alt="" width="48" height="48">
                <?php else: ?>
                    <span class="avatar" aria-hidden="true"><?= $this->e((string) $currentUser['initials']) ?></span>
                <?php endif; ?>
                <span class="site-header__user-name"><?= $this->e((string) $currentUser['name']) ?></span>
            </a>
            <form class="site-header__logout" action="/logout" method="post">
                <input type="hidden" name="csrf_token" value="<?= $this->e($csrfToken) ?>">
                <button class="link-button" type="submit"><?= $this->e($this->t('nav.logout')) ?></button>
            </form>
        <?php elseif ($isPublicHeader): ?>
            <a href="/login"><?= $this->e($this->t('nav.login')) ?></a>
            <a class="button button--primary" href="/tutors"><?= $this->e($this->t('nav.find_tutor')) ?></a>
        <?php endif; ?>

        <?php require __DIR__ . '/language-switch.html.php'; ?>
        <?php require __DIR__ . '/theme-toggle.html.php'; ?>
    </div>
</header>
