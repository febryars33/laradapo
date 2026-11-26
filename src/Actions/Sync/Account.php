<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Account as AccountData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Account as AccountModel;
use Snairbef\Laradapo\Resources\Accounts as AccountsResource;

final readonly class Account
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Account sync action.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Synchronize Dapodik accounts from getPengguna into database.
     */
    public function execute(): int
    {
        $items = (new AccountsResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('accounts', 0);

            return 0;
        }

        $table = (new AccountModel)->getTable();
        $chunkSize = max(1, (int) config('dapodik.chunk', 250));
        $now = now();

        $rows = $items
            ->map(static function (AccountData $account) use ($now): array {
                $data = $account->toDatabase();

                return [
                    'id' => $data['id'],
                    'school_id' => $data['school_id'],
                    'staff_id' => $data['staff_id'],
                    'student_id' => $data['student_id'],
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'role' => $data['role'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'synced' => $data['synced'],
                    'attributes' => $data['attributes'] === null
                        ? null
                        : json_encode($data['attributes'], JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->all();

        $count = DB::transaction(static function () use ($table, $rows, $chunkSize): int {
            foreach (array_chunk($rows, $chunkSize) as $chunk) {
                DB::table($table)->upsert(
                    $chunk,
                    ['id'],
                    [
                        'school_id',
                        'staff_id',
                        'student_id',
                        'name',
                        'email',
                        'role',
                        'phone',
                        'address',
                        'synced',
                        'attributes',
                        'updated_at',
                    ],
                );
            }

            return count($rows);
        });

        Synced::dispatch('accounts', $count);

        return $count;
    }
}
