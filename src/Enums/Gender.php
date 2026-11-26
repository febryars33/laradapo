<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Enums;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';

    /**
     * Parse a Dapodik gender code ('L' or 'P') into a Gender enum case.
     */
    public static function parse(?string $code): ?self
    {
        return self::fromDapodik($code);
    }

    /**
     * Parse a Dapodik gender code ('L' or 'P') into a Gender enum case.
     */
    public static function fromDapodik(?string $code): ?self
    {
        if ($code === null) {
            return null;
        }

        return match (strtoupper(trim($code))) {
            'L' => self::Male,
            'P' => self::Female,
            default => null,
        };
    }
}
