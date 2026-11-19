<?php

declare(strict_types=1);

use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\School;
use Snairbef\Laradapo\Resources\Schools;

it('normalizes single associative rows object from getSekolah into dto collection', function (): void {
    $transport = new class implements Transport
    {
        public function get(string $path, array $query = []): array
        {
            return [
                'results' => 1,
                'id' => 'sekolah_id',
                'rows' => [
                    'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                    'nama' => 'SMAS PGRI 1 BANDUNG',
                    'nss' => '302026006044',
                    'npsn' => '20219780',
                    'bentuk_pendidikan_id_str' => 'SMA',
                    'status_sekolah_str' => 'Swasta',
                    'alamat_jalan' => 'JL. SUKAGALIH NO. 80',
                    'rt' => '3',
                    'rw' => '5',
                    'kode_wilayah' => '026024AB',
                    'kode_pos' => '40163',
                    'nomor_telepon' => '0222030708',
                    'nomor_fax' => '',
                    'email' => 'smaspgri1bandung@gmail.com',
                    'website' => 'http://smaspgri1bandung.sch.id',
                    'is_sks' => false,
                    'lintang' => '-6.891800000000',
                    'bujur' => '107.590000000000',
                    'dusun' => 'Sukagalih',
                    'desa_kelurahan' => 'Sukagalih',
                    'kecamatan' => 'Kec. Sukajadi',
                    'kabupaten_kota' => 'Kota Bandung',
                    'provinsi' => 'Prov. Jawa Barat',
                    'is_sync_to_server' => true,
                ],
            ];
        }
    };

    $school = (new Schools($transport))->first();

    expect($school)->toBeInstanceOf(School::class)
        ->and($school->uuid)->toBe('edf64da8-b68b-495e-86bc-bf84b7abc7ac')
        ->and($school->name)->toBe('SMAS PGRI 1 BANDUNG')
        ->and($school->npsn)->toBe('20219780')
        ->and($school->sks)->toBeFalse()
        ->and($school->synced)->toBeTrue()
        ->and($school->attributes['fax'])->toBeNull()
        ->and($school->attributes['latitude'])->toBe(-6.8918)
        ->and($school->attributes['longitude'])->toBe(107.59);
});
