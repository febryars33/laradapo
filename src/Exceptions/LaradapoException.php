<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Exceptions;

use RuntimeException;

final class LaradapoException extends RuntimeException
{
    /**
     * Create an exception for a missing or empty required configuration value.
     */
    public static function missing(string $key): self
    {
        return new self("Dapodik configuration [{$key}] is required and cannot be empty.");
    }

    /**
     * Create an exception for a failed HTTP response from Dapodik.
     */
    public static function failed(string $path, int $status, string $reason = ''): self
    {
        $suffix = $reason !== '' ? ": {$reason}" : '.';

        return new self("Dapodik request to [{$path}] failed with HTTP status {$status}{$suffix}");
    }

    /**
     * Create an exception for an invalid Dapodik response payload.
     */
    public static function invalid(string $path, string $reason): self
    {
        return new self("Invalid Dapodik response payload from [{$path}]: {$reason}");
    }
}
