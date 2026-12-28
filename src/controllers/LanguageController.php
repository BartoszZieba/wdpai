<?php

declare(strict_types=1);

namespace App\Controller;

use App\Support\Translator;

final class LanguageController extends AppController
{
    public function config(): void
    {
        $locale = Translator::locale();
        $messages = Translator::jsMessages();
        $config = json_encode(
            [
                'locale' => $locale,
                'js' => $messages['js'],
                'data' => $messages['data'],
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );

        header('Content-Type: application/javascript; charset=UTF-8');
        header('Cache-Control: no-store, private');
        echo 'window.MaturaKorki = ' . $config . ';';
    }

    public function index(): void
    {
        $locale = isset($_GET['lang']) && is_string($_GET['lang']) ? $_GET['lang'] : 'pl';
        Translator::setLocale($locale);

        $redirect = isset($_GET['redirect']) && is_string($_GET['redirect'])
            ? trim($_GET['redirect'])
            : '/';

        // Tylko lokalna ścieżka aplikacji; bez protokołu, hosta i podwójnego slasha.
        if (
            $redirect === ''
            || $redirect[0] !== '/'
            || str_starts_with($redirect, '//')
            || str_contains($redirect, '\\')
            || preg_match('/[\r\n]/', $redirect) === 1
            || str_starts_with($redirect, '/language')
        ) {
            $redirect = '/';
        }

        $this->redirect($redirect);
    }
}
