<?php

declare(strict_types=1);

namespace App\Service;

use App\Exceptions\AvatarUploadException;
use App\Support\Translator;

/**
 * Bezpieczny upload avatara użytkownika.
 *
 * Plik jest sprawdzany po stronie serwera: rozmiar, rzeczywisty typ MIME
 * (finfo), typ obrazu z getimagesize i wymiary. Nazwa jest losowa, a plik
 * trafia do publicznego katalogu uploadów, nigdy pod nazwę od klienta.
 */
final class AvatarService
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const MAX_DIMENSION = 4096;

    /** @var array<string, string> */
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @var array<int, string> */
    private const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG,
        IMAGETYPE_WEBP,
    ];

    public function __construct(
        private readonly string $directory = __DIR__ . '/../../public/uploads/avatars',
        private readonly string $publicPrefix = '/uploads/avatars',
    ) {
    }

    /**
     * Zapisuje plik z formularza HTTP.
     *
     * @param array<string, mixed> $file
     */
    public function store(array $file, int $userId): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new AvatarUploadException(Translator::t('avatar.error.too_large'));
        }

        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new AvatarUploadException(Translator::t('avatar.error.missing'));
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new AvatarUploadException(Translator::t('avatar.error.upload'));
        }

        $tmpPath = $file['tmp_name'] ?? null;
        $size = $file['size'] ?? null;

        if (!is_string($tmpPath) || $tmpPath === '' || !is_int($size)) {
            throw new AvatarUploadException(Translator::t('avatar.error.invalid'));
        }

        if (!is_uploaded_file($tmpPath)) {
            throw new AvatarUploadException(Translator::t('avatar.error.invalid'));
        }

        $extension = $this->validateFile($tmpPath, $size);
        $destination = $this->destinationPath($extension);

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new AvatarUploadException(Translator::t('avatar.error.store'));
        }

        $this->ensureDirectory();

        return $this->publicPath(basename($destination));
    }

    /**
     * Zapisuje istniejący plik lokalny (testy jednostkowe / narzędzia CLI).
     * Produkcyjna ścieżka HTTP korzysta wyłącznie z store().
     */
    public function storeFromPath(string $sourcePath, int $size, int $userId): string
    {
        if (!is_file($sourcePath)) {
            throw new AvatarUploadException(Translator::t('avatar.error.missing'));
        }

        $extension = $this->validateFile($sourcePath, $size);
        $destination = $this->destinationPath($extension);

        if (!copy($sourcePath, $destination)) {
            throw new AvatarUploadException(Translator::t('avatar.error.store'));
        }

        return $this->publicPath(basename($destination));
    }

    /**
     * Waliduje zawartość pliku i zwraca bezpieczne rozszerzenie.
     */
    public function validateFile(string $path, int $size): string
    {
        if ($size <= 0) {
            throw new AvatarUploadException(Translator::t('avatar.error.missing'));
        }

        if ($size > self::MAX_BYTES) {
            throw new AvatarUploadException(Translator::t('avatar.error.too_large'));
        }

        $mime = $this->detectMime($path);

        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new AvatarUploadException(Translator::t('avatar.error.type'));
        }

        $info = @getimagesize($path);

        if (!is_array($info) || !in_array($info[2] ?? 0, self::ALLOWED_IMAGE_TYPES, true)) {
            throw new AvatarUploadException(Translator::t('avatar.error.image'));
        }

        if (($info[0] ?? 0) <= 0 || ($info[1] ?? 0) <= 0
            || ($info[0] ?? 0) > self::MAX_DIMENSION || ($info[1] ?? 0) > self::MAX_DIMENSION) {
            throw new AvatarUploadException(Translator::t('avatar.error.dimensions'));
        }

        return self::ALLOWED_MIME[$mime];
    }

    /**
     * Usuwa poprzedni avatar tylko jeśli leży w katalogu uploadów.
     */
    public function delete(?string $publicPath): void
    {
        if ($publicPath === null || $publicPath === '') {
            return;
        }

        $prefix = rtrim($this->publicPrefix, '/') . '/';

        if (!str_starts_with($publicPath, $prefix)) {
            return;
        }

        $name = basename($publicPath);

        if ($name === '' || $name === '.' || $name === '..') {
            return;
        }

        $file = rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $name;

        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function detectMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            throw new AvatarUploadException(Translator::t('avatar.error.invalid'));
        }

        try {
            $mime = finfo_file($finfo, $path);
        } finally {
            finfo_close($finfo);
        }

        return is_string($mime) ? strtolower($mime) : '';
    }

    private function ensureDirectory(): void
    {
        if (is_dir($this->directory)) {
            return;
        }

        if (!mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new AvatarUploadException(Translator::t('avatar.error.store'));
        }
    }

    private function destinationPath(string $extension): string
    {
        $this->ensureDirectory();

        return rtrim($this->directory, '/\\')
            . DIRECTORY_SEPARATOR
            . bin2hex(random_bytes(16))
            . '.'
            . $extension;
    }

    private function publicPath(string $filename): string
    {
        return rtrim($this->publicPrefix, '/') . '/' . $filename;
    }
}
