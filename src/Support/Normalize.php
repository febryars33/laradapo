<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Support;

final class Normalize
{
    public static function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function upper(mixed $value): ?string
    {
        $text = self::text($value);

        return $text === null ? null : mb_strtoupper($text, 'UTF-8');
    }

    public static function lower(mixed $value): ?string
    {
        $text = self::text($value);

        return $text === null ? null : mb_strtolower($text, 'UTF-8');
    }

    public static function int(mixed $value): ?int
    {
        $text = self::text($value);

        if ($text === null || ! is_numeric($text)) {
            return null;
        }

        return (int) $text;
    }

    public static function bool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $text = self::lower($value);

        return in_array($text, ['1', 'true', 'ya', 'yes'], true);
    }
}
