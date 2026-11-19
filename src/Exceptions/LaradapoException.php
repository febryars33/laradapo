<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Exceptions;

use RuntimeException;

final class LaradapoException extends RuntimeException
{
    public static function missing(string $key): self
    {
        return new self("Dapodik configuration [{$key}] is required and cannot be empty.");
    }

    public static function failed(string $path, int $status, string $reason = ''): self
    {
        $suffix = $reason !== '' ? ": {$reason}" : '.';

        return new self("Dapodik request to [{$path}] failed with HTTP status {$status}{$suffix}");
    }

    public static function invalid(string $path, string $reason): self
    {
        return new self("Invalid Dapodik response payload from [{$path}]: {$reason}");
    }
}
