<?php

declare(strict_types=1);

use Snairbef\Laradapo\Data\Account;

it('parses getPengguna row into Account DTO and normalizes phone to +628', function (): void {
    $dto = Account::fromArray([
        'pengguna_id' => '7faacc4e-d605-4b29-8c70-14fa5046db3d',
        'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
        'ptk_id' => '2f2f88be-028d-4a71-80d6-d049b59acacc',
        'peserta_didik_id' => null,
        'username' => 'SILMI@EXAMPLE.COM',
        'nama' => 'Silmi Ridwan Putri',
        'peran_id_str' => 'PTK',
        'alamat' => 'Jl. Sukagalih No. 80',
        'no_telepon' => '0222011223',
        'no_hp' => '81221176633',
        'is_sync_to_server' => true,
    ]);

    expect($dto)->not->toBeNull()
        ->and($dto?->id)->toBe('7faacc4e-d605-4b29-8c70-14fa5046db3d')
        ->and($dto?->email)->toBe('silmi@example.com')
        ->and($dto?->name)->toBe('SILMI RIDWAN PUTRI')
        ->and($dto?->phone)->toBe('+6281221176633')
        ->and($dto?->synced)->toBeTrue()
        ->and($dto?->attributes)->toBe(['landline' => '0222011223']);
});

it('returns null when pengguna_id is missing', function (): void {
    $dto = Account::fromArray([
        'username' => 'no-id@example.com',
        'nama' => 'Tanpa ID',
    ]);

    expect($dto)->toBeNull();
});
