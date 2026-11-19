<?php

declare(strict_types=1);

use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Resources\Groups;

it('parses groups along with rooms, courses, lessons, and members', function (): void {
    $transport = new class implements Transport
    {
        public function get(string $endpoint, array $query = []): array
        {
            return [
                'results' => 1,
                'rows' => [
                    [
                        'rombongan_belajar_id' => '98bf5511-39e7-4b64-a35e-4e82cf86f73e',
                        'nama' => 'X.3',
                        'tingkat_pendidikan_id' => '10',
                        'semester_id' => '20261',
                        'jenis_rombel' => '1',
                        'jenis_rombel_str' => 'Kelas',
                        'kurikulum_id' => 10311,
                        'kurikulum_id_str' => 'Kurikulum SMA Merdeka',
                        'id_ruang' => '872d554d-f6a7-46c2-a710-1a953f599077',
                        'id_ruang_str' => 'Ruang Kelas X Merdeka 3',
                        'moving_class' => 'Tidak',
                        'ptk_id' => '2f2f88be-6971-40d9-9b48-dc03d99dc811',
                        'ptk_id_str' => 'Silmi Ridwan Putri',
                        'is_sync_to_server' => true,
                        'anggota_rombel' => [
                            [
                                'anggota_rombel_id' => '9ba619fa-1eb1-4c9a-9f5c-e867c3ebbfee',
                                'peserta_didik_id' => '3fa408dc-ac88-464c-a596-96d04d6c5368',
                                'jenis_pendaftaran_id_str' => 'Siswa baru',
                                'is_sync_to_server' => true,
                            ],
                        ],
                        'pembelajaran' => [
                            [
                                'pembelajaran_id' => '3e1076fd-11aa-4d57-8090-11193d8a971e',
                                'mata_pelajaran_id' => 200010300,
                                'mata_pelajaran_id_str' => 'Pendidikan Pancasila',
                                'nama_mata_pelajaran' => 'Pendidikan Pancasila',
                                'ptk_id' => '30e86fd6-0c75-4e7d-acfe-6d4d6c0a7530',
                                'jam_mengajar_per_minggu' => '2',
                                'status_di_kurikulum_str' => 'Matpel Wajib',
                                'is_sync_to_server' => true,
                            ],
                            [
                                'pembelajaran_id' => '38b3dcfd-4b0d-455d-b74e-257804f05aa3',
                                'is_sync_to_server' => true,
                            ],
                        ],
                    ],
                ],
            ];
        }
    };

    $groups = (new Groups($transport))->get();

    expect($groups)->toHaveCount(1)
        ->and($groups[0]->name)->toBe('X.3')
        ->and($groups[0]->grade)->toBe(10)
        ->and($groups[0]->moving)->toBeFalse()
        ->and($groups[0]->room?->name)->toBe('Ruang Kelas X Merdeka 3')
        ->and($groups[0]->members)->toHaveCount(1)
        ->and($groups[0]->lessons)->toHaveCount(1)
        ->and($groups[0]->courses)->toHaveCount(1)
        ->and($groups[0]->courses[0]->name)->toBe('Pendidikan Pancasila');
});
