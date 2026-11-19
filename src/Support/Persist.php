<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class Persist
{
    /**
     * @param  class-string<Model>  $model
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  list<string>  $unique
     * @param  list<string>  $update
     * @param  list<string>  $json
     */
    public function upsert(
        string $model,
        Collection $rows,
        array $unique,
        array $update,
        array $json = [],
        int $chunk = 500,
    ): int {
        if ($rows->isEmpty()) {
            return 0;
        }

        $now = now();
        $total = 0;

        foreach ($rows->chunk($chunk) as $batch) {
            $payload = $batch->map(function (array $row) use ($json, $now): array {
                foreach ($json as $column) {
                    if (array_key_exists($column, $row) && $row[$column] !== null) {
                        $encoded = json_encode($row[$column], JSON_UNESCAPED_UNICODE);
                        $row[$column] = $encoded === false ? null : $encoded;
                    }
                }

                $row['created_at'] ??= $now;
                $row['updated_at'] ??= $now;

                return $row;
            })->values()->all();

            $model::query()->upsert($payload, $unique, [...$update, 'updated_at']);
            $total += count($payload);
        }

        return $total;
    }
}
