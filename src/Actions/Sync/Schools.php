<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use JsonException;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\School as Item;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\School;
use Snairbef\Laradapo\Resources\Schools as Fetcher;

final readonly class Schools
{
    public function __construct(
        private Transport $transport,
    ) {}

    /**
     * @throws JsonException
     */
    public function execute(): int
    {
        $records = (new Fetcher($this->transport))->get();

        if ($records->isEmpty()) {
            Synced::dispatch('schools', 0);

            return 0;
        }

        $chunk = max(1, (int) config('dapodik.chunk', 250));
        $now = now()->toDateTimeString();

        $records->chunk($chunk)->each(function ($batch) use ($now): void {
            $rows = $batch->map(function (Item $item) use ($now): array {
                $data = $item->toArray();
                $data['attributes'] = json_encode($data['attributes'], JSON_THROW_ON_ERROR);
                $data['created_at'] = $now;
                $data['updated_at'] = $now;

                return $data;
            })->all();

            School::query()->upsert(
                values: $rows,
                uniqueBy: ['uuid'],
                update: [
                    'npsn',
                    'nss',
                    'name',
                    'level',
                    'status',
                    'phone',
                    'email',
                    'website',
                    'sks',
                    'synced',
                    'attributes',
                    'updated_at',
                ],
            );
        });

        $count = $records->count();

        Synced::dispatch('schools', $count);

        return $count;
    }
}
