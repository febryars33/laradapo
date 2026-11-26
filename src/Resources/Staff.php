<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Staff as DataStaff;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Staff
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Staff resource fetcher.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Fetch and deduplicate Staff DTOs from Dapodik getGtk endpoint.
     *
     * @return Collection<int, Staff>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getGtk');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows) || $rows === []) {
            return collect();
        }

        $items = array_is_list($rows) ? $rows : [$rows];
        $deduplicated = [];

        foreach ($items as $row) {
            if (! is_array($row) || Normalize::text($row['ptk_id'] ?? null) === null) {
                continue;
            }

            $dto = DataStaff::fromArray($row);

            if ($dto !== null) {
                $deduplicated[$dto->id] = $dto;
            }
        }

        return collect(array_values($deduplicated));
    }
}
