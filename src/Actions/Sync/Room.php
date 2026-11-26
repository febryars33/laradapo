<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Room as RoomData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Room as RoomModel;
use Snairbef\Laradapo\Resources\Rooms as RoomsResource;

final readonly class Room
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Room sync action.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Synchronize room/facility master data from getPrasarana into database.
     */
    public function execute(): int
    {
        $items = (new RoomsResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('rooms', 0);

            return 0;
        }

        $table = (new RoomModel)->getTable();
        $chunkSize = max(1, (int) config('dapodik.chunk', 250));
        $now = now();

        $rows = $items
            ->map(static function (RoomData $room) use ($now): array {
                $data = $room->toDatabase();

                return [
                    'id' => $data['id'],
                    'code' => $data['code'] ?? null,
                    'name' => $data['name'],
                    'kind_id' => $data['kind_id'] ?? null,
                    'kind' => $data['kind'] ?? null,
                    'floor' => $data['floor'] ?? null,
                    'length' => $data['length'] ?? null,
                    'width' => $data['width'] ?? null,
                    'damage_score' => $data['damage_score'] ?? null,
                    'damage_status' => $data['damage_status'] ?? null,
                    'synced' => $data['synced'] ?? false,
                    'attributes' => isset($data['attributes']) && $data['attributes'] !== null
                        ? json_encode($data['attributes'], JSON_THROW_ON_ERROR)
                        : null,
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
                        'code',
                        'name',
                        'kind_id',
                        'kind',
                        'floor',
                        'length',
                        'width',
                        'damage_score',
                        'damage_status',
                        'synced',
                        'attributes',
                        'updated_at',
                    ],
                );
            }

            return count($rows);
        });

        Synced::dispatch('rooms', $count);

        return $count;
    }
}
