<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Snairbef\Laradapo\Laradapo
 */
final class Laradapo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Snairbef\Laradapo\Laradapo::class;
    }
}
