<?php

declare(strict_types=1);

namespace App\Controller;

use App\Support\Auth;

final class AdminController extends AppController
{
    public function users(): void
    {
        if (!Auth::isAdmin()) {
            http_response_code(403);
            $this->render('forbidden', [
                'pageTitle' => 'Brak dostępu — MaturaKorki',
                'headerVariant' => Auth::check() ? 'app' : 'public',
                'showBackToTop' => false,
            ]);

            return;
        }

        $this->render('admin-users', [
            'pageTitle' => 'Użytkownicy — panel administratora',
            'headerVariant' => 'app',
            'stylesheets' => ['/css/users.css'],
            'scripts' => ['/js/users.js'],
        ]);
    }
}
