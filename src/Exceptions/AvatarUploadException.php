<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Błąd walidacji lub zapisu pliku avatara.
 */
final class AvatarUploadException extends RuntimeException
{
}
