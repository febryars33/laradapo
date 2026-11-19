<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Enums;

enum Gender: string
{
    case Male = 'male';
    case Female = 'female';

    public static function parse(?string $code): ?self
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

    public static function fromDapodik(?string $code): ?self
    {
        return self::parse($code);
    }
}
