<?php

declare(strict_types=1);

namespace App\Controller;

use App\Support\Auth;
use App\Support\Session;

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
     * Przekierowanie po zapisie (wzorzec Post/Redirect/Get).
     */
    protected function redirect(string $location, int $status = 303): never
    {
        header('Location: ' . $location, true, $status);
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
