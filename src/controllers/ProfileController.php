<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exceptions\AvatarUploadException;
use App\Repository\UserRepository;
use App\Service\AvatarService;
use App\Support\Auth;
use App\Support\Session;
use App\Support\Translator;

final class ProfileController extends AppController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AvatarService $avatars,
    ) {
    }

    public function uploadAvatar(): void
    {
        $this->requireLogin();

        if (!Session::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Session::flash('profile_errors', [
                'csrf' => Translator::t('login.csrf_error'),
            ]);
            $this->redirect('/dashboard#avatar');
        }

        $user = $this->users->find((int) Auth::id());

        if ($user === null) {
            Auth::logout();
            $this->redirect('/login');
        }

        $newPath = null;

        try {
            $newPath = $this->avatars->store($_FILES['avatar'] ?? [], $user->id);

            if (!$this->users->updateAvatar($user->id, $newPath)) {
                throw new \RuntimeException('Avatar update affected no rows.');
            }

            $updated = $this->users->find($user->id);

            if ($updated === null) {
                throw new \RuntimeException('Updated user could not be loaded.');
            }
        } catch (AvatarUploadException $exception) {
            Session::flash('profile_errors', [
                'avatar' => $exception->getMessage(),
            ]);
            $this->redirect('/dashboard#avatar');
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                $this->avatars->delete($newPath);
            }

            error_log(sprintf(
                'MaturaKorki avatar update failed for user %d: %s',
                $user->id,
                $exception->getMessage(),
            ));
            Session::flash('profile_errors', [
                'avatar' => Translator::t('profile.avatar_error'),
            ]);
            $this->redirect('/dashboard#avatar');
        }

        // Stary plik usuwamy dopiero po udanym zapisie nowej ścieżki.
        $this->avatars->delete($user->avatarPath);
        Auth::refresh($updated);
        Session::flash('profile_notice', Translator::t('profile.avatar_success'));
        $this->redirect('/dashboard#avatar');
    }

}
