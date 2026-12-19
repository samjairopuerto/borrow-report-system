<?php

namespace App\Exceptions;

use RuntimeException;

/** A business rule refused the action. The message is safe to show to the user. */
class DomainRuleException extends RuntimeException
{
    public static function unless(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new self($message);
        }
    }
}
