<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Translator;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    protected function setUp(): void
    {
        Translator::setLocale('pl');
    }

    protected function tearDown(): void
    {
        Translator::setLocale('pl');
    }

    public function testPolishAndEnglishCatalogsContainTheSameKeys(): void
    {
        $pl = require dirname(__DIR__, 2) . '/lang/pl.php';
        $en = require dirname(__DIR__, 2) . '/lang/en.php';

        // Klucze meta (_js, _data) są opcjonalne i mogą występować tylko
        // w jednym katalogu (np. polskie dane z bazy nie wymagają mapy _data).
        $plKeys = array_values(array_filter(array_keys($pl), static fn (string $key): bool => !str_starts_with($key, '_')));
        $enKeys = array_values(array_filter(array_keys($en), static fn (string $key): bool => !str_starts_with($key, '_')));
        sort($plKeys);
        sort($enKeys);

        $this->assertSame($plKeys, $enKeys);
    }

    public function testPlaceholderReplacement(): void
    {
        $message = Translator::t('mail.welcome_subject', ['name' => 'Ola']);

        $this->assertStringContainsString('Ola', $message);
        $this->assertStringNotContainsString('{name}', $message);
    }

    public function testSwitchingLocaleChangesMessage(): void
    {
        $polish = Translator::t('profile.avatar_title');
        Translator::setLocale('en');
        $english = Translator::t('profile.avatar_title');

        $this->assertNotSame('profile.avatar_title', $polish);
        $this->assertNotSame('profile.avatar_title', $english);
        $this->assertNotSame($polish, $english);
    }

    public function testPluralInPolishAndEnglish(): void
    {
        $one = Translator::plural('tutor.reviews_count', 1);
        $few = Translator::plural('tutor.reviews_count', 3);
        $many = Translator::plural('tutor.reviews_count', 5);

        $this->assertStringContainsString('1', $one);
        $this->assertStringContainsString('3', $few);
        $this->assertStringContainsString('5', $many);
        $this->assertNotSame($one, $few);

        Translator::setLocale('en');
        $this->assertStringContainsString('1', Translator::plural('tutor.reviews_count', 1));
        $this->assertStringContainsString('2', Translator::plural('tutor.reviews_count', 2));
    }

    public function testDataTranslatesKnownDatabaseValue(): void
    {
        $this->assertSame('Rozszerzenie', Translator::data('Rozszerzenie'));
        Translator::setLocale('en');

        $this->assertNotSame('Rozszerzenie', Translator::data('Rozszerzenie'));
    }

    public function testJsMessagesExposeJsAndDataGroups(): void
    {
        $messages = Translator::jsMessages();

        $this->assertIsArray($messages['js']);
        $this->assertIsArray($messages['data']);
        $this->assertNotEmpty($messages['js']);
    }
}
