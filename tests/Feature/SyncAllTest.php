<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Facades\Laradapo;
use Snairbef\Laradapo\Jobs\SyncEntityJob;
use Snairbef\Laradapo\Models\Account;
use Snairbef\Laradapo\Models\Course;
use Snairbef\Laradapo\Models\Group;
use Snairbef\Laradapo\Models\Lesson;
use Snairbef\Laradapo\Models\Member;
use Snairbef\Laradapo\Models\Room;
use Snairbef\Laradapo\Models\School;
use Snairbef\Laradapo\Models\Staff;
use Snairbef\Laradapo\Models\Student;

it('syncs master to child entities in order, normalizes phones to +628, and resolves relations', function (): void {
    Event::fake([Synced::class]);

    Http::fake([
        '*/WebService/getSekolah*' => Http::response([
            'rows' => [
                'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                'npsn' => '20219780',
                'nss' => '302026006044',
                'nama' => 'SMAS PGRI 1 BANDUNG',
                'bentuk_pendidikan_id_str' => 'SMA',
                'status_sekolah_str' => 'Swasta',
                'alamat_jalan' => 'JL. SUKAGALIH NO. 80',
                'kode_pos' => '40163',
                'nomor_telepon' => '08112092415',
                'provinsi' => 'Prov. Jawa Barat',
                'kabupaten_kota' => 'Kota Bandung',
                'kecamatan' => 'Kec. Sukajadi',
                'desa_kelurahan' => 'Sukagalih',
                'dusun' => 'Sukagalih',
                'rw' => '05',
                'rt' => '03',
                'is_sync_to_server' => true,
            ],
        ]),
        '*/WebService/getPrasarana*' => Http::response([
            'rows' => [
                [
                    'id_tanah' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                    'bangunan' => [
                        [
                            'id_bangunan' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                            'nama' => 'Bangunan Utama',
                            'ruang' => [
                                [
                                    'id_ruang' => '872d554d-2f83-4bd3-93a8-86884f07cdf9',
                                    'kode_ruang' => 'R.60',
                                    'nama_ruang' => 'Ruang Kelas X Merdeka 3',
                                    'jenis_prasarana_id' => 1,
                                    'jenis_prasarana_id_str' => 'Ruang Teori/Kelas',
                                    'lantai_ke' => '1',
                                    'panjang' => 9,
                                    'lebar' => 8,
                                    'nilai_kerusakan' => 0,
                                    'kriteria_kerusakan' => 'Belum diisi',
                                    'is_sync_to_server' => true,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]),
        '*/WebService/getGtk*' => Http::response([
            'rows' => [
                [
                    'ptk_id' => '2f2f88be-028d-4a71-80d6-d049b59acacc',
                    'ptk_terdaftar_id' => '11111111-2222-3333-4444-555555555555',
                    'nama' => 'Silmi Ridwan Putri',
                    'jenis_kelamin' => 'P',
                    'jenis_ptk_id' => '92',
                    'jenis_ptk_id_str' => 'Guru',
                    'jabatan_ptk_id_str' => 'Guru Matematika',
                    'no_hp' => '81221176633',
                    'is_sync_to_server_ptk' => true,
                ],
                [
                    'ptk_id' => '5d5097b0-0761-41c4-ad35-b731f021688d',
                    'nama' => 'Panji Permana',
                    'jenis_ptk_id' => '93',
                    'jenis_ptk_id_str' => 'Tenaga Kependidikan',
                    'jabatan_ptk_id_str' => 'Pesuruh/Office Boy',
                    'is_sync_to_server_ptk' => true,
                ],
            ],
        ]),
        '*/WebService/getPesertaDidik*' => Http::response([
            'rows' => [
                [
                    'peserta_didik_id' => 'ea3b77bb-6f9c-402b-bec8-23a739553413',
                    'registrasi_id' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
                    'rombongan_belajar_id' => 'b3f01240-30c4-4e06-80d7-8b753b4e7e9e',
                    'nama' => 'Salma Maulida',
                    'nisn' => '0096580722',
                    'jenis_kelamin' => 'P',
                    'nomor_telepon_seluler' => '085624358044',
                    'tingkat_pendidikan_id' => '10',
                    'semester_id' => '20261',
                    'is_sync_to_server' => true,
                ],
            ],
        ]),
        '*/WebService/getRombonganBelajar*' => Http::response([
            'rows' => [
                [
                    'rombongan_belajar_id' => 'b3f01240-30c4-4e06-80d7-8b753b4e7e9e',
                    'nama' => 'X.3',
                    'tingkat_pendidikan_id' => '10',
                    'jenis_rombel_str' => 'Kelas',
                    'semester_id' => '20261',
                    'id_ruang' => '872d554d-2f83-4bd3-93a8-86884f07cdf9',
                    'ptk_id' => '2f2f88be-028d-4a71-80d6-d049b59acacc',
                    'is_sync_to_server' => true,
                    'pembelajaran' => [
                        [
                            'pembelajaran_id' => '95771977-91cf-40c0-8970-105817df0914',
                            'mata_pelajaran_id' => 200010300,
                            'mata_pelajaran_id_str' => 'Pendidikan Pancasila',
                            'nama_mata_pelajaran' => 'Pendidikan Pancasila',
                            'ptk_id' => '2f2f88be-028d-4a71-80d6-d049b59acacc',
                            'jam_mengajar_per_minggu' => '2',
                            'status_di_kurikulum_str' => 'Matpel Wajib',
                            'is_sync_to_server' => true,
                        ],
                    ],
                    'anggota_rombel' => [
                        [
                            'anggota_rombel_id' => 'a80d7f56-2e0e-4b6d-8489-0884fdd78ef0',
                            'peserta_didik_id' => 'ea3b77bb-6f9c-402b-bec8-23a739553413',
                            'jenis_pendaftaran_id_str' => 'Siswa baru',
                            'is_sync_to_server' => true,
                        ],
                    ],
                ],
            ],
        ]),
        '*/WebService/getPengguna*' => Http::response([
            'rows' => [
                [
                    'pengguna_id' => '7faacc4e-d605-4b29-8c70-14fa5046db3d',
                    'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                    'ptk_id' => '2f2f88be-028d-4a71-80d6-d049b59acacc',
                    'username' => 'silmi@example.com',
                    'nama' => 'Silmi Ridwan Putri',
                    'peran_id_str' => 'PTK',
                    'no_hp' => '081221176633',
                    'is_sync_to_server' => true,
                ],
            ],
        ]),
    ]);

    $summary = Laradapo::sync()->all();

    expect($summary)->toBe([
        'school' => 1,
        'rooms' => 1,
        'staff' => 2,
        'students' => 1,
        'groups' => 1,
        'accounts' => 1,
    ]);

    $school = School::query()->first();
    expect($school?->id)->toBe('edf64da8-b68b-495e-86bc-bf84b7abc7ac')
        ->and($school?->phone)->toBe('+628112092415')
        ->and($school?->meta?->city)->toBe('Kota Bandung')
        ->and($school?->meta?->rt)->toBe('03');

    $staff = Staff::query()->find('2f2f88be-028d-4a71-80d6-d049b59acacc');
    expect($staff?->phone)->toBe('+6281221176633')
        ->and(Staff::query()->teachers()->count())->toBe(1)
        ->and(Staff::query()->employees()->count())->toBe(1);

    $group = Group::query()->with(['teacher', 'room', 'lessons.course', 'students'])->find('b3f01240-30c4-4e06-80d7-8b753b4e7e9e');
    expect($group?->teacher?->id)->toBe('2f2f88be-028d-4a71-80d6-d049b59acacc')
        ->and($group?->room?->id)->toBe('872d554d-2f83-4bd3-93a8-86884f07cdf9')
        ->and($group?->lessons)->toHaveCount(1)
        ->and($group?->lessons->first()?->course?->code)->toBe('200010300')
        ->and($group?->students)->toHaveCount(1)
        ->and($group?->students->first()?->id)->toBe('ea3b77bb-6f9c-402b-bec8-23a739553413');

    expect(Room::query()->count())->toBe(1)
        ->and(Course::query()->count())->toBe(1)
        ->and(Lesson::query()->count())->toBe(1)
        ->and(Member::query()->count())->toBe(1)
        ->and(Student::query()->first()?->phone)->toBe('+6285624358044')
        ->and(Account::query()->first()?->staff?->id)->toBe('2f2f88be-028d-4a71-80d6-d049b59acacc');

    Event::assertDispatched(Synced::class, 6);
});

it('dispatches sync jobs to configured queue', function (): void {
    Queue::fake();

    Laradapo::dispatch()->on('dapodik-sync')->all();

    Queue::assertPushed(SyncEntityJob::class, 6);
    Queue::assertPushedOn('dapodik-sync', SyncEntityJob::class);
});
