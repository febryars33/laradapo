<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Account as AccountData;
use Snairbef\Laradapo\Data\Staff as StaffData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Account as AccountModel;
use Snairbef\Laradapo\Models\Staff as StaffModel;
use Snairbef\Laradapo\Resources\Staff as StaffResource;
use Snairbef\Laradapo\Support\Persist;

final readonly class Staff
{
    public function __construct(
        private Transport $transport,
    ) {}

    public function execute(): int
    {
        $items = (new StaffResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('staff', 0);

            return 0;
        }

        $persist = new Persist;

        $count = DB::transaction(function () use ($items, $persist): int {
            $staffRows = $items->map(static fn (StaffData $staff): array => $staff->toDatabase());

            $accountRows = $items
                ->flatMap(static fn (StaffData $staff): array => $staff->accounts)
                ->unique(static fn (AccountData $account): string => $account->uuid)
                ->map(static fn (AccountData $account): array => $account->toDatabase())
                ->values();

            $synced = $persist->upsert(
                model: StaffModel::class,
                rows: $staffRows,
                unique: ['uuid'],
                update: ['institution', 'name', 'email', 'phone', 'address', 'roles', 'synced', 'attributes'],
                json: ['roles', 'attributes'],
            );

            $persist->upsert(
                model: AccountModel::class,
                rows: $accountRows,
                unique: ['uuid'],
                update: ['owner', 'institution', 'pupil', 'email', 'role', 'synced'],
            );

            return $synced;
        });

        Synced::dispatch('staff', $count);

        return $count;
    }
}
