<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exceptions\EmailAlreadyExistsException;
use App\Repository\UserRepository;
use App\Support\Auth;
use App\Support\Session;
use App\Validation\AuthValidator;

final class SecurityController extends AppController
{
    private const ROLES = [
        'student' => 'Uczeń',
        'tutor' => 'Korepetytor',
    ];

    private const DUMMY_PASSWORD_HASH = '$2y$10$pgWZlhJAtViOvXz4VavFculIUqsNYzterXKpXZuzkG9EzMW7dGUaq';

    public function __construct(private readonly UserRepository $users)
    {
    }

    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::isAdmin() ? '/admin/users' : '/dashboard');
        }

        $errors = Session::pull('errors', []);
        $old = Session::pull('old', []);
        $notice = $this->loginNotice();

        $this->renderLogin(
            is_array($errors) ? $errors : [],
            is_array($old) && is_string($old['email'] ?? null) ? $old['email'] : '',
            is_string($notice) ? $notice : null,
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

        $user = $this->users->findByEmail($data['email']);
        $passwordHash = $user?->passwordHash ?? self::DUMMY_PASSWORD_HASH;

        if ($user === null || !password_verify($data['password'], $passwordHash)) {
            http_response_code(422);
            $this->renderLogin(
                ['login' => 'Nieprawidłowy e-mail lub hasło.'],
                $data['email'],
            );

            return;
        }

        if ($user->isBlocked) {
            http_response_code(422);
            $this->renderLogin(
                ['login' => 'Konto jest zablokowane.'],
                $data['email'],
            );

            return;
        }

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

        if ($errors === [] && $this->users->emailExists($data['email'])) {
            $errors['email'] = 'Konto dla tego adresu e-mail już istnieje.';
        }

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', $this->safeRegisterData($data));
            $this->redirect('/register');
        }

        try {
            $this->users->create(
                $data['name'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role'],
            );
        } catch (EmailAlreadyExistsException) {
            Session::flash('errors', ['email' => 'Konto dla tego adresu e-mail już istnieje.']);
            Session::flash('old', $this->safeRegisterData($data));
            $this->redirect('/register');
        }

        $this->redirect('/login?registered=1');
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
    private function renderLogin(array $errors, string $email, ?string $notice = null): void
    {
        $this->render('auth/login', [
            'pageTitle' => 'Zaloguj się — MaturaKorki',
            'errors' => $errors,
            'email' => $email,
            'notice' => $notice,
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
            return 'Konto zostało utworzone. Możesz się zalogować.';
        }

        if (isset($_GET['logged_out'])) {
            return 'Zostałeś wylogowany.';
        }

        return null;
    }
}
