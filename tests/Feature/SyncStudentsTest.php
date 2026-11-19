<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Facades\Laradapo;
use Snairbef\Laradapo\Jobs\Sync\Students as SyncStudentsJob;
use Snairbef\Laradapo\Models\Group;
use Snairbef\Laradapo\Models\Member;
use Snairbef\Laradapo\Models\Student;

uses(RefreshDatabase::class);

it('syncs students and resolves classroom and pivot relations', function (): void {
    Event::fake([Synced::class]);

    $group = Group::query()->create([
        'uuid' => '731ceea9-eac2-4386-970a-11a88548df04',
        'name' => 'X.2',
        'grade' => 10,
        'type' => 'Kelas',
        'semester' => '20261',
    ]);

    Member::query()->create([
        'uuid' => '8bfc796a-3fd5-4d3d-8ea0-82390d34a252',
        'classroom' => $group->uuid,
        'pupil' => '0d3a97e1-56e3-4d1b-a873-000c49ba227b',
        'admission' => 'Siswa baru',
    ]);

    $this->app->instance(Transport::class, new class implements Transport
    {
        public function get(string $endpoint, array $query = []): array
        {
            return [
                'results' => 1,
                'rows' => [
                    [
                        'registrasi_id' => '43f29fca-f358-4561-9a3c-2279b1344165',
                        'peserta_didik_id' => '0d3a97e1-56e3-4d1b-a873-000c49ba227b',
                        'nama' => 'Vicky Sanjaya Ilham',
                        'nisn' => '0113600262',
                        'jenis_kelamin' => 'L',
                        'tingkat_pendidikan_id' => '10',
                        'semester_id' => '20261',
                        'rombongan_belajar_id' => '731ceea9-eac2-4386-970a-11a88548df04',
                        'anggota_rombel_id' => '8bfc796a-3fd5-4d3d-8ea0-82390d34a252',
                        'is_sync_to_server' => true,
                    ],
                ],
            ];
        }
    });

    $count = Laradapo::sync()->students();

    $student = Student::query()->with(['group', 'groups'])->firstOrFail();

    expect($count)->toBe(1)
        ->and($student->name)->toBe('VICKY SANJAYA ILHAM')
        ->and($student->group?->name)->toBe('X.2')
        ->and($student->groups)->toHaveCount(1)
        ->and($group->fresh()?->students)->toHaveCount(1);

    Event::assertDispatched(Synced::class, fn (Synced $event): bool => $event->resource === 'students' && $event->count === 1);
});

it('runs artisan laradapo:sync command synchronously and via queue', function (): void {
    Queue::fake();
    config()->set('dapodik.queue', 'dapodik');

    $this->app->instance(Transport::class, new class implements Transport
    {
        public function get(string $endpoint, array $query = []): array
        {
            return ['results' => 0, 'rows' => []];
        }
    });

    $this->artisan('laradapo:sync students')
        ->assertSuccessful();

    $this->artisan('laradapo:sync all --queue')
        ->assertSuccessful();

    Queue::assertPushedOn('dapodik', SyncStudentsJob::class);
});
