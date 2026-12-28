<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exceptions\EmailAlreadyExistsException;
use App\Repository\UserRepository;
use App\Support\Auth;
use App\Support\Session;
use App\Support\Translator;
use App\Validation\AuthValidator;
use JsonException;

/**
 * Chronione endpointy JSON do zarządzania kontami (Lab 11).
 */
final class UserApiController extends AppController
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function index(): void
    {
        $this->requireAdminApi();

        $this->json(['data' => $this->users->findAllForAdmin()]);
    }

    public function store(): void
    {
        $this->requireAdminApi();
        $this->requireCsrfApi();

        $validator = new AuthValidator();
        $data = $validator->normalizeCreateUser($this->readJsonBody());
        $errors = $validator->validateCreateUser($data);

        if ($errors !== []) {
            $this->json([
                'error' => implode(' ', $errors),
                'errors' => $errors,
            ], 422);
        }

        try {
            $user = $this->users->create(
                $data['name'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role'],
            );
        } catch (EmailAlreadyExistsException $exception) {
            $this->json([
                'error' => $exception->getMessage(),
                'errors' => ['email' => $exception->getMessage()],
            ], 422);
        }

        $this->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'isBlocked' => $user->isBlocked,
            ],
        ], 201);
    }

    public function block(int $id): void
    {
        $this->requireAdminApi();
        $this->requireCsrfApi();

        if ($id === Auth::id()) {
            $this->json(['error' => Translator::t('error.self_block')], 422);
        }

        $payload = $this->readJsonBody();

        if (!array_key_exists('isBlocked', $payload) || !is_bool($payload['isBlocked'])) {
            $this->json(['error' => Translator::t('error.is_blocked_boolean')], 422);
        }

        if ($this->users->find($id) === null) {
            $this->json(['error' => Translator::t('error.not_found')], 404);
        }

        if (!$this->users->setBlocked($id, $payload['isBlocked'])) {
            $this->json(['error' => Translator::t('error.not_found')], 404);
        }

        $this->json([
            'data' => [
                'id' => $id,
                'isBlocked' => $payload['isBlocked'],
            ],
        ]);
    }

    public function delete(int $id): void
    {
        $this->requireAdminApi();
        $this->requireCsrfApi();

        if ($id === Auth::id()) {
            $this->json(['error' => Translator::t('error.self_delete')], 422);
        }

        if (!$this->users->delete($id)) {
            $this->json(['error' => Translator::t('error.not_found')], 404);
        }

        $this->noContent();
    }

    private function requireAdminApi(): void
    {
        if (!Auth::isAdmin()) {
            $this->json(['error' => Translator::t('error.forbidden')], 403);
        }
    }

    private function requireCsrfApi(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!Session::verifyCsrf($token)) {
            $this->json(['error' => Translator::t('error.csrf')], 403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || trim($raw) === '') {
            $this->json(['error' => Translator::t('error.json_missing')], 400);
        }

        try {
            $payload = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->json(['error' => Translator::t('error.json_invalid')], 400);
        }

        if (!is_array($payload)) {
            $this->json(['error' => Translator::t('error.json_object')], 400);
        }

        return $payload;
    }
}
