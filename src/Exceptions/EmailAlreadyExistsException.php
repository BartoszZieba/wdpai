<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Konflikt unikalności adresu e-mail zgłoszony przez bazę danych.
 */
final class EmailAlreadyExistsException extends \RuntimeException
{
}
