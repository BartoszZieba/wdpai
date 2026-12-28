<?php

declare(strict_types=1);

namespace App\Controller;

use App\Support\Auth;
use App\Support\Session;
use App\Support\Translator;

abstract class AppController
{
    protected function render(string $template, array $variables = []): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/public/views/';
        $templatePath = $viewsPath . $template . '.html.php';
        $layoutPath = $viewsPath . 'layout.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        if (!is_file($layoutPath)) {
            throw new \RuntimeException('Layout not found.');
        }

        // Layout i partiale potrzebują wspólnego stanu sesji w każdym widoku.
        $variables['currentUser'] ??= Auth::user();
        $variables['csrfToken'] ??= Session::csrfToken();

        extract($variables, EXTR_SKIP);

        ob_start();
        require $templatePath;
        $content = ob_get_clean();

        require $layoutPath;
    }

    protected function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Tłumaczenie tekstu UI w widokach i partialach.
     *
     * @param array<string, scalar|null> $params
     */
    protected function t(string $key, array $params = []): string
    {
        return Translator::t($key, $params);
    }

    /**
     * @param array<string, scalar|null> $params
     */
    protected function plural(string $key, int $count, array $params = []): string
    {
        return Translator::plural($key, $count, $params);
    }

    /**
     * Tłumaczenie wartości pochodzącej z bazy (poziom, dział, bio, opinia).
     */
    protected function d(string $value): string
    {
        return Translator::data($value);
    }

    /**
     * @return array{js: array<string, string>, data: array<string, string>}
     */
    protected function jsMessages(): array
    {
        return Translator::jsMessages();
    }

    /**
     * Przekierowanie po zapisie (wzorzec Post/Redirect/Get).
     */
    protected function redirect(string $location, int $status = 303): never
    {
        header('Location: ' . $location, true, $status);
        exit;
    }

    /**
     * Odpowiedź JSON dla endpointów API.
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );
        exit;
    }

    protected function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    /**
     * Chroni akcję po stronie serwera. Samo ukrycie linku nie jest autoryzacją.
     */
    protected function requireLogin(?string $intendedUrl = null): void
    {
        if (Auth::check()) {
            return;
        }

        $intendedUrl ??= (string) ($_SERVER['REQUEST_URI'] ?? '/dashboard');
        Auth::rememberIntended($intendedUrl);
        $this->redirect('/login');
    }
}
