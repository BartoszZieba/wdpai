<?php

declare(strict_types=1);

use App\Controller\AdminController;
use App\Controller\AppController;
use App\Controller\BookingController;
use App\Controller\DashboardController;
use App\Controller\DefaultController;
use App\Controller\LanguageController;
use App\Controller\ProfileController;
use App\Controller\SecurityController;
use App\Controller\TutorController;
use App\Controller\UserApiController;
use App\Database;
use App\Repository\BookingRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\TutorRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\AvatarService;
use App\Service\MailService;
use App\Support\Request;
use App\Support\Session;
use App\Support\Translator;

require_once dirname(__DIR__) . '/vendor/autoload.php';
Request::enforceHttps();
Request::sendSecurityHeaders();

try {
    Session::start();
    Translator::init();

    $pdo = (new Database())->connect();
    $tutorRepository = new TutorRepository($pdo);
    $bookingRepository = new BookingRepository($pdo);
    $userRepository = new UserRepository($pdo);
    $loginAttemptRepository = new LoginAttemptRepository($pdo);
    $mailService = new MailService();
    $avatarService = new AvatarService();

    /**
     * Punkt składania zależności: kontrolery dostają repozytoria,
     * zamiast tworzyć połączenie lub repozytorium samodzielnie.
     */
    $controllerFactory = static function (string $class) use (
        $tutorRepository,
        $bookingRepository,
        $userRepository,
        $loginAttemptRepository,
        $mailService,
        $avatarService,
    ): AppController {
        return match ($class) {
            DefaultController::class => new DefaultController($tutorRepository),
            TutorController::class => new TutorController($tutorRepository),
            BookingController::class => new BookingController($tutorRepository, $bookingRepository),
            DashboardController::class => new DashboardController($bookingRepository),
            SecurityController::class => new SecurityController($userRepository, $loginAttemptRepository, $mailService),
            ProfileController::class => new ProfileController($userRepository, $avatarService),
            AdminController::class => new AdminController(),
            UserApiController::class => new UserApiController($userRepository),
            LanguageController::class => new LanguageController(),
            default => throw new \RuntimeException('Nieznany kontroler: ' . $class),
        };
    };

    $routing = new Routing($controllerFactory);

    // Publiczne widoki projektu.
    $routing->get('/', DefaultController::class, 'index');
    $routing->get('/language', LanguageController::class, 'index');
    $routing->get('/i18n-config.js', LanguageController::class, 'config');
    $routing->get('/tutors', TutorController::class, 'index');
    $routing->get('/tutors/{id}', TutorController::class, 'show');
    $routing->get('/booking', BookingController::class, 'index');
    $routing->get('/booking/success', BookingController::class, 'success');
    $routing->post('/booking', BookingController::class, 'store');
    $routing->get('/dashboard', DashboardController::class, 'index');
    $routing->post('/profile/avatar', ProfileController::class, 'uploadAvatar');

    // Konta: logowanie, rejestracja i bezpieczne wylogowanie (Lab 9).
    $routing->get('/login', SecurityController::class, 'login');
    $routing->post('/login', SecurityController::class, 'loginSubmit');
    $routing->get('/register', SecurityController::class, 'register');
    $routing->post('/register', SecurityController::class, 'registerSubmit');
    $routing->post('/logout', SecurityController::class, 'logout');

    // Panel administratora i chronione API użytkowników (Lab 11).
    $routing->get('/admin/users', AdminController::class, 'users');
    $routing->get('/api/users', UserApiController::class, 'index');
    $routing->post('/api/users', UserApiController::class, 'store');
    $routing->patch('/api/users/{id}/block', UserApiController::class, 'block');
    $routing->delete('/api/users/{id}', UserApiController::class, 'delete');

    $routeFound = $routing->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
    );

    if (!$routeFound) {
        http_response_code(404);
        (new DefaultController())->notFound();
    }
} catch (\Throwable $exception) {
    error_log(sprintf(
        'MaturaKorki error: %s in %s:%d',
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
    ));

    http_response_code(500);
    (new DefaultController())->serverError();
}
