<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Facades\Laradapo;
use Snairbef\Laradapo\Jobs\Sync\Staff as SyncStaffJob;
use Snairbef\Laradapo\Models\Account;
use Snairbef\Laradapo\Models\Staff;

uses(RefreshDatabase::class);

it('syncs staff and accounts into database with relations', function (): void {
    Event::fake([Synced::class]);

    $this->app->instance(Transport::class, new class implements Transport
    {
        public function get(string $endpoint, array $query = []): array
        {
            return [
                'results' => 2,
                'rows' => [
                    [
                        'pengguna_id' => '09609e09-8be5-45e9-86fb-62bf31f21f99',
                        'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                        'username' => 'smapgri1bdgjabar@gmail.com',
                        'nama' => 'Hafied Fauzan M',
                        'peran_id_str' => 'Operator Sekolah',
                        'ptk_id' => '20b7ee23-79fc-40bb-a481-b9ab0938697f',
                        'peserta_didik_id' => null,
                        'is_sync_to_server' => true,
                    ],
                    [
                        'pengguna_id' => '31bfb69e-b221-435a-adaa-33357364ce8a',
                        'sekolah_id' => 'edf64da8-b68b-495e-86bc-bf84b7abc7ac',
                        'username' => 'ptrz246@gmail.com',
                        'nama' => 'Hafied Fauzan Muharom',
                        'peran_id_str' => 'PTK',
                        'ptk_id' => '20b7ee23-79fc-40bb-a481-b9ab0938697f',
                        'peserta_didik_id' => null,
                        'is_sync_to_server' => true,
                    ],
                ],
            ];
        }
    });

    $count = Laradapo::sync()->staff();

    $person = Staff::query()->with('accounts')->firstOrFail();

    expect($count)->toBe(1)
        ->and(Staff::query()->count())->toBe(1)
        ->and(Account::query()->count())->toBe(2)
        ->and($person->name)->toBe('HAFIED FAUZAN MUHAROM')
        ->and($person->accounts)->toHaveCount(2);

    Event::assertDispatched(Synced::class, fn (Synced $event): bool => $event->resource === 'staff' && $event->count === 1);
});

it('dispatches staff sync job to configured queue', function (): void {
    Queue::fake();
    config()->set('dapodik.queue', 'dapodik');

    Laradapo::dispatch()->staff();

    Queue::assertPushedOn('dapodik', SyncStaffJob::class);
});
