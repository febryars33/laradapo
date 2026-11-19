<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Staff as StaffData;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Staff
{
    public function __construct(
        private Transport $transport,
    ) {}

    /**
     * @return Collection<int, StaffData>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getPengguna');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows)) {
            return collect();
        }

        if (isset($rows['pengguna_id'])) {
            $rows = [$rows];
        }

        /** @var array<string, list<array<string, mixed>>> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            if (Normalize::text($row['peserta_didik_id'] ?? null) !== null) {
                continue;
            }

            $key = Normalize::text($row['ptk_id'] ?? null) ?? Normalize::text($row['pengguna_id'] ?? null);

            if ($key === null) {
                continue;
            }

            $grouped[$key][] = $row;
        }

        return collect($grouped)
            ->map(fn (array $items, string $uuid): StaffData => StaffData::fromRows($uuid, $items))
            ->values();
    }
}
