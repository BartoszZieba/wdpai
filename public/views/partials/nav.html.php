<?php
$variant = $navVariant ?? 'public';
$currentUser = $currentUser ?? null;
$isLoggedIn = is_array($currentUser);
$collapsible = $variant === 'public';
$backTutorId = isset($tutor) && is_object($tutor) && isset($tutor->id) ? (int) $tutor->id : 1;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isAdminUsersPage = $currentPath === '/admin/users';
$navAriaKey = $variant === 'app' ? 'nav.aria_app' : ($variant === 'minimal' ? 'nav.aria_booking' : 'nav.aria_main');
?>
<nav
    class="site-nav"
    id="site-nav"
    aria-label="<?= $this->e($this->t($navAriaKey)) ?>"
    <?= $collapsible ? 'data-collapsible="true"' : '' ?>
>
    <?php if ($variant === 'app'): ?>
        <a href="/tutors"><?= $this->e($this->t('nav.search')) ?></a>
        <a href="/dashboard"<?= $isAdminUsersPage ? '' : ' aria-current="page"' ?>><?= $this->e($this->t('nav.my_lessons')) ?></a>
        <?php if ($isLoggedIn && ($currentUser['role'] ?? '') === 'admin'): ?>
            <a href="/admin/users"<?= $isAdminUsersPage ? ' aria-current="page"' : '' ?>><?= $this->e($this->t('nav.users')) ?></a>
        <?php endif; ?>
    <?php elseif ($variant === 'minimal'): ?>
        <a href="/tutors/<?= (int) $backTutorId ?>"><?= $this->e($this->t('nav.back_profile')) ?></a>
    <?php else: ?>
        <a href="/#jak-to-dziala"><?= $this->e($this->t('nav.how')) ?></a>
        <a href="/tutors"><?= $this->e($this->t('nav.tutors')) ?></a>
        <?php if ($isLoggedIn): ?>
            <a href="/dashboard"><?= $this->e($this->t('nav.my_lessons')) ?></a>
        <?php endif; ?>
        <a href="/#dla-korepetytorow"><?= $this->e($this->t('nav.for_tutors')) ?></a>
    <?php endif; ?>
</nav>
