<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Support;

use Illuminate\Support\Str;
use Propaganistas\LaravelPhone\PhoneNumber;
use Throwable;

final class Normalize
{
    /**
     * Normalize mixed input into a trimmed string or null.
     */
    public static function text(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }

        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Normalize mixed input into an uppercase trimmed string or null.
     */
    public static function upper(mixed $value): ?string
    {
        $text = self::text($value);

        if ($text === null) {
            return null;
        }

        return Str::upper($text);
    }

    /**
     * Normalize mixed input into a lowercase trimmed string or null.
     */
    public static function lower(mixed $value): ?string
    {
        $text = self::text($value);

        if ($text === null) {
            return null;
        }

        return Str::lower($text);
    }

    /**
     * Normalize mixed input into a strict integer or null.
     */
    public static function int(mixed $value): ?int
    {
        if (is_bool($value) || is_array($value) || is_object($value)) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        if ($trimmed === '' || preg_match('/^-?\d+$/', $trimmed) !== 1) {
            return null;
        }

        return (int) $trimmed;
    }

    /**
     * Normalize mixed input into a boolean value safely.
     */
    public static function bool(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return match ($value) {
                1 => true,
                0 => false,
                default => $default,
            };
        }

        if (! is_string($value)) {
            return $default;
        }

        return match (Str::lower(trim($value))) {
            '1', 'true', 'yes', 'y', 'ya' => true,
            '0', 'false', 'no', 'n', 'tidak' => false,
            default => $default,
        };
    }

    /**
     * Normalize Indonesian mobile numbers into E.164 format (+628...).
     */
    public static function mobilePhone(mixed $value): ?string
    {
        $raw = self::text($value);

        if ($raw === null) {
            return null;
        }

        $digitsOnly = preg_replace('/\D+/', '', $raw);

        if (! is_string($digitsOnly) || $digitsOnly === '') {
            return null;
        }

        $national8 = match (true) {
            str_starts_with($digitsOnly, '628') => substr($digitsOnly, 2),
            str_starts_with($digitsOnly, '08') => substr($digitsOnly, 1),
            str_starts_with($digitsOnly, '8') => $digitsOnly,
            default => null,
        };

        if ($national8 === null || preg_match('/^8\d{7,12}$/', $national8) !== 1) {
            return null;
        }

        $e164 = '+62'.$national8;

        if (class_exists(PhoneNumber::class)) {
            try {
                $phone = PhoneNumber::make($e164, 'ID');
                $formatted = $phone->formatE164();

                if (str_starts_with($formatted, '+628')) {
                    return $formatted;
                }
            } catch (Throwable) {
                // Fallback to normalized +628... E.164 format below.
            }
        }

        return $e164;
    }
}
