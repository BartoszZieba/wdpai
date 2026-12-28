<?php

declare(strict_types=1);

namespace App\Controller;

use App\Support\Auth;
use App\Support\Translator;

final class AdminController extends AppController
{
    public function users(): void
    {
        if (!Auth::isAdmin()) {
            http_response_code(403);
            $this->render('forbidden', [
                'pageTitle' => Translator::t('meta.forbidden_title'),
                'headerVariant' => Auth::check() ? 'app' : 'public',
                'showBackToTop' => false,
            ]);

            return;
        }

        $this->render('admin-users', [
            'pageTitle' => Translator::t('meta.admin_users_title'),
            'headerVariant' => 'app',
            'stylesheets' => ['/css/users.css'],
            'scripts' => ['/js/users.js'],
        ]);
    }
}
