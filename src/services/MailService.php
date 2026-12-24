<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Klient SMTP dla lokalnego Mailpita.
 *
 * Wiadomości są wysyłane bezpośrednio przez gniazdo TCP, bez zewnętrznej
 * biblioteki — dzięki temu cała rozmowa SMTP jest jawna i łatwa do
 * zdiagnozowania w Laboratorium 13.
 */
final class MailService
{
    private string $host;

    private int $port;

    private string $from;

    private string $fromName;

    private int $timeout;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $from = null,
        ?string $fromName = null,
        ?int $timeout = null,
    ) {
        $this->host = $host ?? self::environment('MAIL_HOST', 'mailpit');
        $this->port = $port ?? (int) self::environment('MAIL_PORT', '1025');
        $this->from = $from ?? self::environment('MAIL_FROM', 'noreply@maturakorki.local');
        $this->fromName = $fromName ?? self::environment('MAIL_FROM_NAME', 'MaturaKorki');
        $this->timeout = $timeout ?? (int) self::environment('MAIL_TIMEOUT', '10');

        if ($this->port < 1 || $this->port > 65535) {
            throw new RuntimeException('Nieprawidłowy port SMTP.');
        }

        if ($this->timeout < 1) {
            throw new RuntimeException('Nieprawidłowy timeout SMTP.');
        }

        if (filter_var($this->from, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Nieprawidłowy adres nadawcy SMTP.');
        }
    }

    public function sendWelcomeEmail(string $to, string $name): void
    {
        $safeName = trim(preg_replace('/[\r\n]+/', ' ', $name) ?? $name);
        $displayName = $safeName !== '' ? $safeName : 'Maturzysto';

        $subject = 'Witaj w MaturaKorki, ' . $displayName . '!';
        $body = "Cześć {$displayName},\n\n"
            . "dziękujemy za utworzenie konta w MaturaKorki.\n"
            . "Teraz możesz przeglądać profile korepetytorów, sprawdzać opinie "
            . "i rezerwować termin online.\n\n"
            . "Jeśli to nie Ty zakładasz konto, zignoruj tę wiadomość.\n\n"
            . "Pozdrawiamy,\n"
            . "Zespół MaturaKorki\n";

        $this->send($to, $subject, $body);
    }

    public function send(string $to, string $subject, string $body): void
    {
        $to = trim($to);

        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Nieprawidłowy adres odbiorcy SMTP.');
        }

        $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject) ?? $subject);

        $errorCode = 0;
        $errorMessage = '';
        $socket = @fsockopen(
            $this->host,
            $this->port,
            $errorCode,
            $errorMessage,
            $this->timeout,
        );

        if ($socket === false) {
            throw new RuntimeException(
                "Połączenie SMTP nie powiodło się: {$errorMessage} ({$errorCode}).",
            );
        }

        stream_set_timeout($socket, $this->timeout);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, "EHLO maturakorki.local\r\n", [250]);
            $this->command($socket, 'MAIL FROM:<' . $this->from . ">\r\n", [250]);
            $this->command($socket, 'RCPT TO:<' . $to . ">\r\n", [250, 251]);
            $this->command($socket, "DATA\r\n", [354]);

            $encodedFromName = $this->encodeHeader($this->fromName);
            $encodedSubject = $this->encodeHeader($subject);

            $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
            $safeBody = preg_replace('/^\./m', '..', $normalizedBody) ?? $normalizedBody;
            $safeBody = str_replace("\n", "\r\n", $safeBody);

            if (!str_ends_with($safeBody, "\r\n")) {
                $safeBody .= "\r\n";
            }

            $message = "From: {$encodedFromName} <{$this->from}>\r\n"
                . "To: <{$to}>\r\n"
                . "Subject: {$encodedSubject}\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n"
                . "\r\n"
                . $safeBody
                . ".\r\n";

            $this->command($socket, $message, [250]);
            $this->command($socket, "QUIT\r\n", [221]);
        } finally {
            fclose($socket);
        }
    }

    /**
     * @param list<int> $expectedCodes
     */
    private function command($socket, string $command, array $expectedCodes): void
    {
        $length = strlen($command);
        $offset = 0;

        while ($offset < $length) {
            $written = fwrite($socket, substr($command, $offset));

            if ($written === false || $written === 0) {
                throw new RuntimeException('Nie udało się wysłać polecenia SMTP.');
            }

            $offset += $written;
        }

        $this->expect($socket, $expectedCodes);
    }

    /**
     * @param list<int> $expectedCodes
     */
    private function expect($socket, array $expectedCodes): void
    {
        $response = '';

        do {
            $line = fgets($socket, 512);

            if ($line === false) {
                throw new RuntimeException('Serwer SMTP przerwał połączenie.');
            }

            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($line, 0, 3);

        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException(
                'Serwer SMTP odrzucił polecenie: ' . trim($response),
            );
        }
    }

    private function encodeHeader(string $value): string
    {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private static function environment(string $key, string $default): string
    {
        $value = getenv($key);

        return is_string($value) && $value !== '' ? $value : $default;
    }
}
