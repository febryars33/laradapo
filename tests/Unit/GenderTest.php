<?php

declare(strict_types=1);

use Snairbef\Laradapo\Enums\Gender;

it('parses dapodik gender codes into English enum cases', function (?string $input, ?Gender $expected) {
    expect(Gender::parse($input))->toBe($expected);
})->with([
    'male uppercase' => ['L', Gender::Male],
    'male lowercase with spaces' => [' l ', Gender::Male],
    'female uppercase' => ['P', Gender::Female],
    'female lowercase' => ['p', Gender::Female],
    'null value' => [null, null],
    'empty string' => ['', null],
    'unknown code' => ['X', null],
]);
