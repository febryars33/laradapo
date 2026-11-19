<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Facades\Laradapo;
use Snairbef\Laradapo\Jobs\Sync\Schools as SyncSchoolsJob;
use Snairbef\Laradapo\Models\School;

it('syncs school data into database and dispatches synced event', function (): void {
    Event::fake([Synced::class]);

    $this->app->bind(Transport::class, fn (): Transport => new class implements Transport
    {
        public function get(string $path, array $query = []): array
        {
            return [
                'results' => 1,
                'rows' => [
                    'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                    'nama' => 'SMAS PGRI 1 BANDUNG',
                    'npsn' => '20219780',
                    'bentuk_pendidikan_id_str' => 'SMA',
                    'status_sekolah_str' => 'Swasta',
                    'kabupaten_kota' => 'Kota Bandung',
                    'lintang' => '-6.891800000000',
                    'bujur' => '107.590000000000',
                    'is_sks' => false,
                    'is_sync_to_server' => true,
                ],
            ];
        }
    });

    $count = Laradapo::sync()->schools();

    expect($count)->toBe(1)
        ->and(School::query()->count())->toBe(1);

    $school = School::query()->firstOrFail();

    expect($school->name)->toBe('SMAS PGRI 1 BANDUNG')
        ->and($school->attributes['city'])->toBe('Kota Bandung')
        ->and($school->attributes['latitude'])->toBe(-6.8918);

    Event::assertDispatched(Synced::class, fn (Synced $event): bool => $event->resource === 'schools' && $event->count === 1);
});

it('dispatches school sync job to configured queue', function (): void {
    Queue::fake();
    config()->set('dapodik.queue', 'dapodik');

    Laradapo::dispatch()->schools();

    Queue::assertPushedOn('dapodik', SyncSchoolsJob::class);
});
