<?php

declare(strict_types=1);

use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Enums\Gender;
use Snairbef\Laradapo\Resources\Students;

it('parses students, uppercases person names, normalizes empty strings, and filters invalid rows', function (): void {
    $transport = new class implements Transport
    {
        public function get(string $endpoint, array $query = []): array
        {
            return [
                'results' => 2,
                'rows' => [
                    [
                        'registrasi_id' => '43f29fca-f358-4561-9a3c-2279b1344165',
                        'peserta_didik_id' => '0d3a97e1-56e3-4d1b-a873-000c49ba227b',
                        'nama' => 'Fadhly Rizky Daffin',
                        'nisn' => '0102154030',
                        'nipd' => '242510138',
                        'jenis_kelamin' => 'L',
                        'tempat_lahir' => 'Bandung',
                        'tanggal_lahir' => '2010-05-11',
                        'agama_id' => 1,
                        'agama_id_str' => 'Islam',
                        'nama_ayah' => 'Ropi Cahya Uting',
                        'nama_ibu' => 'Mellyana',
                        'nama_wali' => '',
                        'email' => 'Boenkjaya86@gmail.com',
                        'tingkat_pendidikan_id' => '10',
                        'semester_id' => '20261',
                        'tanggal_masuk_sekolah' => '2026-07-01',
                        'sekolah_asal' => ' ',
                        'rombongan_belajar_id' => '731ceea9-eac2-4386-970a-11a88548df04',
                        'anggota_rombel_id' => '8bfc796a-3fd5-4d3d-8ea0-82390d34a252',
                        'is_sync_to_server' => true,
                    ],
                    [
                        'registrasi_id' => '70f6748b-d8fe-435e-b387-e50bb2c09c77',
                        'nipd' => '242510010',
                    ],
                ],
            ];
        }
    };

    $students = (new Students($transport))->get();

    expect($students)->toHaveCount(1)
        ->and($students[0]->name)->toBe('FADHLY RIZKY DAFFIN')
        ->and($students[0]->gender)->toBe(Gender::Male)
        ->and($students[0]->father)->toBe('ROPI CAHYA UTING')
        ->and($students[0]->mother)->toBe('MELLYANA')
        ->and($students[0]->guardian)->toBeNull()
        ->and($students[0]->origin)->toBeNull()
        ->and($students[0]->email)->toBe('boenkjaya86@gmail.com')
        ->and($students[0]->grade)->toBe(10);
});
