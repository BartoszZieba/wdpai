<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exceptions\EmailAlreadyExistsException;
use App\Repository\LoginAttemptRepository;
use App\Repository\UserRepository;
use App\Service\MailService;
use App\Support\Auth;
use App\Support\Request;
use App\Support\Session;
use App\Validation\AuthValidator;

final class SecurityController extends AppController
{
    private const ROLES = [
        'student' => 'Uczeń',
        'tutor' => 'Korepetytor',
    ];

    private const DUMMY_PASSWORD_HASH = '$2y$10$pgWZlhJAtViOvXz4VavFculIUqsNYzterXKpXZuzkG9EzMW7dGUaq';

    private const LOCKED_MESSAGE = 'Zbyt wiele nieudanych prób logowania. Odczekaj 15 minut i spróbuj ponownie.';

    public function __construct(
        private readonly UserRepository $users,
        private readonly LoginAttemptRepository $attempts,
        private readonly MailService $mailer,
    ) {
    }

    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::isAdmin() ? '/admin/users' : '/dashboard');
        }

        $errors = Session::pull('errors', []);
        $old = Session::pull('old', []);
        $notice = $this->loginNotice();
        $locked = $this->attempts->countRecentFailuresForIp(Request::clientIp())
            >= LoginAttemptRepository::MAX_FAILURES;

        $this->renderLogin(
            is_array($errors) ? $errors : [],
            is_array($old) && is_string($old['email'] ?? null) ? $old['email'] : '',
            is_string($notice) ? $notice : null,
            $locked,
        );
    }

    public function loginSubmit(): void
    {
        $validator = new AuthValidator();
        $data = $validator->normalizeLogin($_POST);

        if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->renderLogin(
                ['csrf' => 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.'],
                $data['email'],
            );

            return;
        }

        $errors = $validator->validateLogin($data);

        if ($errors !== []) {
            http_response_code(422);
            $this->renderLogin($errors, $data['email']);

            return;
        }

        $ipAddress = Request::clientIp();
        $email = $data['email'];

        if ($this->attempts->countRecentFailures($email, $ipAddress) >= LoginAttemptRepository::MAX_FAILURES) {
            http_response_code(429);
            $this->renderLogin(
                ['login' => self::LOCKED_MESSAGE],
                $email,
                null,
                true,
            );

            return;
        }

        $user = $this->users->findByEmail($email);
        $passwordHash = $user?->passwordHash ?? self::DUMMY_PASSWORD_HASH;

        if ($user === null || !password_verify($data['password'], $passwordHash)) {
            $this->attempts->record($email, $ipAddress, false);
            error_log(sprintf(
                'MaturaKorki failed login for %s from %s',
                $email,
                $ipAddress,
            ));

            $failures = $this->attempts->countRecentFailures($email, $ipAddress);
            $locked = $failures >= LoginAttemptRepository::MAX_FAILURES;
            http_response_code($locked ? 429 : 401);
            $this->renderLogin(
                ['login' => $locked ? self::LOCKED_MESSAGE : 'Nieprawidłowy e-mail lub hasło.'],
                $email,
                null,
                $locked,
            );

            return;
        }

        if ($user->isBlocked) {
            $this->attempts->record($email, $ipAddress, false);
            error_log(sprintf(
                'MaturaKorki blocked login for %s from %s',
                $email,
                $ipAddress,
            ));
            http_response_code(403);
            $this->renderLogin(
                ['login' => 'Konto jest zablokowane.'],
                $email,
            );

            return;
        }

        $this->attempts->record($email, $ipAddress, true);
        Auth::login($user);
        $this->redirect(
            Auth::pullIntended() ?? ($user->isAdmin() ? '/admin/users' : '/dashboard'),
        );
    }

    public function register(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::isAdmin() ? '/admin/users' : '/dashboard');
        }

        $errors = Session::pull('errors', []);
        $old = Session::pull('old', []);
        $notice = Session::pull('auth_notice');
        $requestedRole = $_GET['role'] ?? 'student';
        $oldRole = is_array($old) && is_string($old['role'] ?? null) ? $old['role'] : '';
        $role = array_key_exists($oldRole, self::ROLES)
            ? $oldRole
            : (is_string($requestedRole) && array_key_exists($requestedRole, self::ROLES)
                ? $requestedRole
                : 'student');

        $this->render('auth/register', [
            'pageTitle' => 'Załóż konto — MaturaKorki',
            'errors' => is_array($errors) ? $errors : [],
            'name' => is_array($old) && is_string($old['name'] ?? null) ? $old['name'] : '',
            'email' => is_array($old) && is_string($old['email'] ?? null) ? $old['email'] : '',
            'role' => $role,
            'consent' => is_array($old) && ($old['consent'] ?? false) === true,
            'roles' => self::ROLES,
            'notice' => is_string($notice) ? $notice : null,
            'showBackToTop' => false,
        ]);
    }

    public function registerSubmit(): void
    {
        $validator = new AuthValidator();
        $data = $validator->normalizeRegister($_POST);

        if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $this->renderRegister($data, [
                'csrf' => 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.',
            ]);

            return;
        }

        $errors = $validator->validateRegister($data);

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $this->safeRegisterData($data));
            $this->redirect('/register');
        }

        // Hash liczymy zawsze, również dla zajętego e-maila, żeby czas
        // odpowiedzi nie ujawniał, czy konto już istnieje.
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

        $created = false;

        try {
            $this->users->create(
                $data['name'],
                $data['email'],
                $passwordHash,
                $data['role'],
            );
            $created = true;
        } catch (EmailAlreadyExistsException) {
            error_log(sprintf(
                'MaturaKorki registration attempt for existing email from %s',
                Request::clientIp(),
            ));
        }

        $mailStatus = 'sent';

        if ($created) {
            try {
                $this->mailer->sendWelcomeEmail($data['email'], $data['name']);
            } catch (\Throwable $exception) {
                error_log(sprintf(
                    'MaturaKorki welcome mail failed for %s: %s',
                    $data['email'],
                    $exception->getMessage(),
                ));
                $mailStatus = 'failed';
            }
        }

        // Dla zajętego adresu nie wysyłamy kolejnej wiadomości, ale zostawiamy
        // ten sam komunikat i mail=sent, żeby rejestracja nie ujawniała kont.
        $this->redirect('/login?registered=1&mail=' . $mailStatus);
    }

    /**
     * Wylogowanie zmienia stan, więc wymaga POST i tokenu CSRF.
     */
    public function logout(): void
    {
        if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }

        Auth::logout();
        $this->redirect('/login?logged_out=1');
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderLogin(
        array $errors,
        string $email,
        ?string $notice = null,
        bool $locked = false,
    ): void {
        $this->render('auth/login', [
            'pageTitle' => 'Zaloguj się — MaturaKorki',
            'errors' => $errors,
            'email' => $email,
            'notice' => $notice,
            'locked' => $locked,
            'showBackToTop' => false,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $errors
     */
    private function renderRegister(array $data, array $errors): void
    {
        $this->render('auth/register', [
            'pageTitle' => 'Załóż konto — MaturaKorki',
            'errors' => $errors,
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'consent' => $data['consent'],
            'roles' => self::ROLES,
            'showBackToTop' => false,
        ]);
    }

    /**
     * @param array{name: string, email: string, password: string, password_confirm: string, role: string, consent: bool} $data
     * @return array{name: string, email: string, role: string, consent: bool}
     */
    private function safeRegisterData(array $data): array
    {
        return [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'consent' => $data['consent'],
        ];
    }

    private function loginNotice(): ?string
    {
        $notice = Session::pull('auth_notice');

        if (is_string($notice) && $notice !== '') {
            return $notice;
        }

        if (isset($_GET['registered'])) {
            $mailStatus = $_GET['mail'] ?? null;

            if ($mailStatus === 'failed') {
                return 'Jeśli podany adres e-mail był dostępny, konto zostało utworzone, ale nie udało się wysłać wiadomości powitalnej. Spróbuj się zalogować.';
            }

            return 'Jeśli podany adres e-mail był dostępny, konto zostało utworzone. Wysłaliśmy wiadomość powitalną. Spróbuj się zalogować.';
        }

        if (isset($_GET['logged_out'])) {
            return 'Zostałeś wylogowany.';
        }

        return null;
    }
}
