#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * CRON: wysyła przypomnienia o lekcjach w ciągu najbliższych 24 godzin.
 *
 * Uruchomienie:
 *   docker compose exec -T php php bin/send-reminders.php
 *
 * Skrypt jest idempotentny — wątpliwość rozstrzyga atomowa aktualizacja
 * reminder_sent_at (claimReminder). Błąd SMTP zwalnia rezerwację, więc
 * następny przebieg ponowi wysyłkę.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Database;
use App\Repository\BookingRepository;
use App\Service\MailService;
use App\Support\Translator;

Translator::setLocale('pl');

try {
    $connection = (new Database())->connect();
    $bookings = new BookingRepository($connection);
    $mailer = new MailService();
} catch (Throwable $exception) {
    fwrite(STDERR, '[reminders] Inicjalizacja nie powiodła się: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

try {
    $due = $bookings->dueForReminder();
} catch (Throwable $exception) {
    fwrite(STDERR, '[reminders] Nie udało się pobrać rezerwacji: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

if ($due === []) {
    fwrite(STDOUT, '[reminders] Brak lekcji do przypomnienia.' . PHP_EOL);
    exit(0);
}

$sent = 0;
$failed = 0;

foreach ($due as $booking) {
    if (!$bookings->claimReminder($booking->id)) {
        continue;
    }

    try {
        $subject = Translator::t('mail.reminder_subject');
        $body = Translator::t('mail.reminder_body', [
            'name' => $booking->studentName,
            'tutor' => $booking->tutorName,
            'topic' => Translator::data($booking->topic),
            'slot' => Translator::data($booking->slot),
        ]);

        $mailer->send($booking->email, $subject, $body);
        $sent++;
        fwrite(STDOUT, sprintf(
            '[reminders] Wysłano %s do %s (termin: %s).' . PHP_EOL,
            $booking->id,
            $booking->email,
            $booking->scheduledAt ?? $booking->slot,
        ));
    } catch (Throwable $exception) {
        $failed++;
        $bookings->releaseReminder($booking->id);
        fwrite(STDERR, sprintf(
            '[reminders] Błąd dla %s: %s' . PHP_EOL,
            $booking->id,
            $exception->getMessage(),
        ));
    }
}

fwrite(STDOUT, sprintf(
    '[reminders] Zakończono: wysłano %d, błędów %d.' . PHP_EOL,
    $sent,
    $failed,
));

exit($failed > 0 ? 1 : 0);
