<?php

declare(strict_types=1);

arch('uses strict types across all source files')
    ->expect('Snairbef\Laradapo')
    ->toUseStrictTypes();

arch('contracts are interfaces')
    ->expect('Snairbef\Laradapo\Contracts')
    ->toBeInterfaces();

arch('enums are backed enums')
    ->expect('Snairbef\Laradapo\Enums')
    ->toBeEnums();

arch('data objects are readonly')
    ->expect('Snairbef\Laradapo\Data')
    ->toBeReadonly();

arch('exceptions extend runtime exception')
    ->expect('Snairbef\Laradapo\Exceptions')
    ->toExtend(RuntimeException::class);

arch('does not use debugging functions')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
