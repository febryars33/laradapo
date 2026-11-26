<?php

declare(strict_types=1);

use Snairbef\Laradapo\Data\Student;
use Snairbef\Laradapo\Enums\Gender;

it('parses dapodik gender codes into Gender enum cases', function (?string $input, ?Gender $expected): void {
    expect(Gender::fromDapodik($input))->toBe($expected)
        ->and(Gender::parse($input))->toBe($expected);
})->with([
    'male uppercase' => ['L', Gender::Male],
    'male lowercase with spaces' => [' l ', Gender::Male],
    'female uppercase' => ['P', Gender::Female],
    'female lowercase' => ['p', Gender::Female],
    'empty string' => ['', null],
    'unknown code' => ['X', null],
    'null value' => [null, null],
]);

it('persists normalized gender enum value in Student DTO', function (): void {
    $maleStudent = Student::fromArray([
        'peserta_didik_id' => '0d3a97e1-56e3-4d1b-a873-000c49ba227b',
        'nama' => 'Budi Santoso',
        'jenis_kelamin' => 'L',
    ]);

    $femaleStudent = Student::fromArray([
        'peserta_didik_id' => '1d3a97e1-56e3-4d1b-a873-000c49ba227b',
        'nama' => 'Siti Aminah',
        'jenis_kelamin' => 'P',
    ]);

    expect($maleStudent->gender)->toBe(Gender::Male)
        ->and($maleStudent->toDatabase()['gender'])->toBe('male')
        ->and($femaleStudent->gender)->toBe(Gender::Female)
        ->and($femaleStudent->toDatabase()['gender'])->toBe('female');
});
