<?php
$variant = $navVariant ?? 'public';
$currentUser = $currentUser ?? null;
$isLoggedIn = is_array($currentUser);
$collapsible = $variant === 'public';
$backTutorId = isset($tutor) && is_object($tutor) && isset($tutor->id) ? (int) $tutor->id : 1;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isAdminUsersPage = $currentPath === '/admin/users';
?>
<nav
    class="site-nav"
    id="site-nav"
    aria-label="<?= $variant === 'app' ? 'Nawigacja aplikacji' : ($variant === 'minimal' ? 'Nawigacja rezerwacji' : 'Nawigacja główna') ?>"
    <?= $collapsible ? 'data-collapsible="true"' : '' ?>
>
    <?php if ($variant === 'app'): ?>
        <a href="/tutors">Szukaj</a>
        <a href="/dashboard"<?= $isAdminUsersPage ? '' : ' aria-current="page"' ?>>Moje lekcje</a>
        <?php if ($isLoggedIn && ($currentUser['role'] ?? '') === 'admin'): ?>
            <a href="/admin/users"<?= $isAdminUsersPage ? ' aria-current="page"' : '' ?>>Użytkownicy</a>
        <?php endif; ?>
    <?php elseif ($variant === 'minimal'): ?>
        <a href="/tutors/<?= (int) $backTutorId ?>">← Wróć do profilu</a>
    <?php else: ?>
        <a href="/#jak-to-dziala">Jak to działa</a>
        <a href="/tutors">Korepetytorzy</a>
        <?php if ($isLoggedIn): ?>
            <a href="/dashboard">Moje lekcje</a>
        <?php endif; ?>
        <a href="/#dla-korepetytorow">Dla korepetytorów</a>
    <?php endif; ?>
</nav>
