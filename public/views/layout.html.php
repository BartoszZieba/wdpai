<?php
$headerVariant = $headerVariant ?? 'public';
$footerVariant = $footerVariant ?? 'public';
$stylesheets = is_array($stylesheets ?? null) ? $stylesheets : [];
$scripts = is_array($scripts ?? null) ? $scripts : [];
$locale = \App\Support\Translator::locale();
?>
<!doctype html>
<html lang="<?= $this->e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FBF8F3">
    <script src="/js/theme-init.js"></script>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/tokens.css">
    <link rel="stylesheet" href="/css/style.css">
    <?php foreach ($stylesheets as $stylesheet): ?>
        <link rel="stylesheet" href="<?= $this->e((string) $stylesheet) ?>">
    <?php endforeach; ?>
    <script src="/i18n-config.js"></script>
    <script src="/js/i18n.js" defer></script>
    <script src="/js/themes.js" defer></script>
    <script src="/js/nav.js" defer></script>
    <script src="/js/forms.js" defer></script>
    <?php foreach ($scripts as $script): ?>
        <script src="<?= $this->e((string) $script) ?>" defer></script>
    <?php endforeach; ?>
    <title><?= $this->e($pageTitle ?? 'MaturaKorki') ?></title>
</head>
<body id="top">
<?php require __DIR__ . '/partials/header.html.php'; ?>

<?= $content ?>

<?php if ($footerVariant === 'minimal'): ?>
    <?php require __DIR__ . '/partials/footer-minimal.html.php'; ?>
<?php else: ?>
    <?php require __DIR__ . '/partials/footer.html.php'; ?>
<?php endif; ?>

<?php if ($showBackToTop ?? true): ?>
    <nav class="back-to-top-nav" aria-label="<?= $this->e($this->t('layout.back_top_aria')) ?>">
        <a class="back-to-top" href="#top" aria-label="<?= $this->e($this->t('layout.back_top_aria')) ?>" title="<?= $this->e($this->t('layout.back_top_title')) ?>">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20">
                <path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </nav>
<?php endif; ?>
</body>
</html>
