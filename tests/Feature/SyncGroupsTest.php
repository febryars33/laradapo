<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Facades\Laradapo;
use Snairbef\Laradapo\Jobs\Sync\Groups as SyncGroupsJob;
use Snairbef\Laradapo\Models\Course;
use Snairbef\Laradapo\Models\Group;
use Snairbef\Laradapo\Models\Lesson;
use Snairbef\Laradapo\Models\Member;
use Snairbef\Laradapo\Models\Room;
use Snairbef\Laradapo\Models\Staff;

uses(RefreshDatabase::class);

it('syncs groups ecosystem and resolves eloquent relations across tables', function (): void {
    Event::fake([Synced::class]);

    Staff::query()->create([
        'uuid' => '2f2f88be-6971-40d9-9b48-dc03d99dc811',
        'name' => 'SILMI RIDWAN PUTRI',
    ]);

    $this->app->instance(Transport::class, new class implements Transport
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
                        'id_ruang' => '872d554d-f6a7-46c2-a710-1a953f599077',
                        'id_ruang_str' => 'Ruang Kelas X Merdeka 3',
                        'moving_class' => 'Tidak',
                        'ptk_id' => '2f2f88be-6971-40d9-9b48-dc03d99dc811',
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
                                'ptk_id' => '2f2f88be-6971-40d9-9b48-dc03d99dc811',
                                'jam_mengajar_per_minggu' => '2',
                                'status_di_kurikulum_str' => 'Matpel Wajib',
                                'is_sync_to_server' => true,
                            ],
                        ],
                    ],
                ],
            ];
        }
    });

    $count = Laradapo::sync()->groups();

    $group = Group::query()->with(['teacher', 'room', 'lessons.course', 'members'])->firstOrFail();

    expect($count)->toBe(1)
        ->and(Room::query()->count())->toBe(1)
        ->and(Course::query()->count())->toBe(1)
        ->and(Lesson::query()->count())->toBe(1)
        ->and(Member::query()->count())->toBe(1)
        ->and($group->teacher?->name)->toBe('SILMI RIDWAN PUTRI')
        ->and($group->room?->name)->toBe('Ruang Kelas X Merdeka 3')
        ->and($group->lessons->first()?->course?->name)->toBe('Pendidikan Pancasila')
        ->and($group->members)->toHaveCount(1);

    Event::assertDispatched(Synced::class, fn (Synced $event): bool => $event->resource === 'groups' && $event->count === 1);
});

it('dispatches groups sync job to configured queue', function (): void {
    Queue::fake();
    config()->set('dapodik.queue', 'dapodik');

    Laradapo::dispatch()->groups();

    Queue::assertPushedOn('dapodik', SyncGroupsJob::class);
});
