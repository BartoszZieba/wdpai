<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\TutorRepository;
use App\Support\Translator;

final class DefaultController extends AppController
{
    public function __construct(private readonly ?TutorRepository $tutors = null)
    {
    }

    public function index(): void
    {
        $allTutors = $this->tutors?->findAll() ?? [];

        $this->render('home', [
            'pageTitle' => Translator::t('meta.home_title'),
            'featuredTutors' => array_slice($allTutors, 0, 3),
            'levels' => ['Podstawa', 'Rozszerzenie'],
            'topics' => $this->tutors?->topics() ?? [],
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => Translator::t('meta.not_found_title'),
        ]);
    }

    public function serverError(): void
    {
        http_response_code(500);
        $this->render('server-error', [
            'pageTitle' => Translator::t('meta.server_error_title'),
        ]);
    }
}
