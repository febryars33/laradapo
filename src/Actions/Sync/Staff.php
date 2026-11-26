<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Staff as StaffData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Staff as StaffModel;
use Snairbef\Laradapo\Resources\Staff as StaffResource;

final readonly class Staff
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Staff sync action.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Synchronize GTK staff data from getGtk into database.
     */
    public function execute(): int
    {
        $items = (new StaffResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('staff', 0);

            return 0;
        }

        $table = (new StaffModel)->getTable();
        $chunkSize = max(1, (int) config('dapodik.chunk', 250));
        $now = now();

        $rows = $items
            ->map(static function (StaffData $staff) use ($now): array {
                $data = $staff->toDatabase();

                return [
                    'id' => $data['id'],
                    'assignment_id' => $data['assignment_id'],
                    'name' => $data['name'],
                    'gender' => $data['gender'],
                    'birthplace' => $data['birthplace'],
                    'birthdate' => $data['birthdate'],
                    'religion' => $data['religion'],
                    'nuptk' => $data['nuptk'],
                    'nip' => $data['nip'],
                    'nik' => $data['nik'],
                    'type_id' => $data['type_id'],
                    'type' => $data['type'],
                    'position' => $data['position'],
                    'employment_status' => $data['employment_status'],
                    'phone' => $data['phone'],
                    'email' => $data['email'],
                    'active' => $data['active'],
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
                        'assignment_id',
                        'name',
                        'gender',
                        'birthplace',
                        'birthdate',
                        'religion',
                        'nuptk',
                        'nip',
                        'nik',
                        'type_id',
                        'type',
                        'position',
                        'employment_status',
                        'phone',
                        'email',
                        'active',
                        'synced',
                        'attributes',
                        'updated_at',
                    ],
                );
            }

            return count($rows);
        });

        Synced::dispatch('staff', $count);

        return $count;
    }
}
