<?php

declare(strict_types=1);

use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Resources\Staff;

it('deduplicates staff sharing the same ptk_id, uppercases names, and maps username to email', function (): void {
    $transport = new class implements Transport
    {
        public function get(string $endpoint, array $query = []): array
        {
            return [
                'results' => 3,
                'rows' => [
                    [
                        'pengguna_id' => '09609e09-8be5-45e9-86fb-62bf31f21f99',
                        'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                        'username' => 'SMAPGRI1BDGJABAR@GMAIL.COM',
                        'nama' => 'Hafied Fauzan M',
                        'peran_id_str' => 'Operator Sekolah',
                        'alamat' => null,
                        'no_telepon' => '',
                        'no_hp' => '089644298936',
                        'ptk_id' => '20b7ee23-79fc-40bb-a481-b9ab0938697f',
                        'peserta_didik_id' => null,
                        'is_sync_to_server' => true,
                    ],
                    [
                        'pengguna_id' => '31bfb69e-b221-435a-adaa-33357364ce8a',
                        'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                        'username' => 'PTRZ246@GMAIL.COM',
                        'nama' => 'Hafied Fauzan Muharom',
                        'peran_id_str' => 'PTK',
                        'alamat' => 'Jl Cijerokaso No.18',
                        'no_telepon' => '08112092415',
                        'no_hp' => '089644298936',
                        'ptk_id' => '20b7ee23-79fc-40bb-a481-b9ab0938697f',
                        'peserta_didik_id' => null,
                        'is_sync_to_server' => true,
                    ],
                    [
                        'pengguna_id' => '86032fae-f1da-41b3-b4d6-f613f4bf6d17',
                        'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                        'username' => 'admin@school.test',
                        'nama' => 'Admin Murni',
                        'peran_id_str' => 'Operator Sekolah',
                        'ptk_id' => null,
                        'peserta_didik_id' => null,
                        'is_sync_to_server' => false,
                    ],
                ],
            ];
        }
    };

    $staff = (new Staff($transport))->get();

    expect($staff)->toHaveCount(2)
        ->and($staff[0]->uuid)->toBe('20b7ee23-79fc-40bb-a481-b9ab0938697f')
        ->and($staff[0]->name)->toBe('HAFIED FAUZAN MUHAROM')
        ->and($staff[0]->email)->toBe('ptrz246@gmail.com')
        ->and($staff[0]->roles)->toBe(['Operator Sekolah', 'PTK'])
        ->and($staff[0]->accounts)->toHaveCount(2)
        ->and($staff[1]->uuid)->toBe('86032fae-f1da-41b3-b4d6-f613f4bf6d17')
        ->and($staff[1]->name)->toBe('ADMIN MURNI')
        ->and($staff[1]->email)->toBe('admin@school.test');
});
