<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\School as SchoolData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\School as SchoolModel;
use Snairbef\Laradapo\Resources\Schools as SchoolsResource;

final readonly class School
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new School sync action.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Synchronize school master data from getSekolah into database.
     */
    public function execute(): int
    {
        $items = (new SchoolsResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('school', 0);

            return 0;
        }

        $table = (new SchoolModel)->getTable();
        $chunkSize = max(1, (int) config('dapodik.chunk', 250));
        $now = now();

        $rows = $items
            ->map(static function (SchoolData $school) use ($now): array {
                $data = $school->toDatabase();

                return [
                    'id' => $data['id'],
                    'npsn' => $data['npsn'],
                    'nss' => $data['nss'],
                    'name' => $data['name'],
                    'level' => $data['level'],
                    'status' => $data['status'],
                    'address' => $data['address'],
                    'postal_code' => $data['postal_code'],
                    'region_code' => $data['region_code'],
                    'phone' => $data['phone'],
                    'fax' => $data['fax'],
                    'email' => $data['email'],
                    'website' => $data['website'],
                    'sks' => $data['sks'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'synced' => $data['synced'],
                    'meta' => isset($data['meta']) && is_array($data['meta'])
                        ? json_encode($data['meta'], JSON_THROW_ON_ERROR)
                        : null,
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
                        'npsn',
                        'nss',
                        'name',
                        'level',
                        'status',
                        'address',
                        'postal_code',
                        'region_code',
                        'phone',
                        'fax',
                        'email',
                        'website',
                        'sks',
                        'latitude',
                        'longitude',
                        'synced',
                        'meta',
                        'attributes',
                        'updated_at',
                    ],
                );
            }

            return count($rows);
        });

        Synced::dispatch('school', $count);

        return $count;
    }
}
