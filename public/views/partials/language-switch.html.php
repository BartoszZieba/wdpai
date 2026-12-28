<?php
$currentLocale = \App\Support\Translator::locale();
$currentPath = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$languageUrl = static function (string $locale) use ($currentPath): string {
    return '/language?' . http_build_query([
        'lang' => $locale,
        'redirect' => $currentPath,
    ]);
};
?>
<div class="language-switch" role="group" aria-label="<?= $this->e($this->t('language.label')) ?>">
    <a
        class="language-switch__link"
        href="<?= $this->e($languageUrl('pl')) ?>"
        hreflang="pl"
        lang="pl"
        title="<?= $this->e($this->t('language.switch_pl')) ?>"
        <?= $currentLocale === 'pl' ? 'aria-current="true"' : '' ?>
    >PL</a>
    <span aria-hidden="true">/</span>
    <a
        class="language-switch__link"
        href="<?= $this->e($languageUrl('en')) ?>"
        hreflang="en"
        lang="en"
        title="<?= $this->e($this->t('language.switch_en')) ?>"
        <?= $currentLocale === 'en' ? 'aria-current="true"' : '' ?>
    >EN</a>
</div>
