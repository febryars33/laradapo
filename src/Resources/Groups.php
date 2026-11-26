<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Group;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Groups
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Groups resource fetcher.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Fetch and deduplicate Group DTOs from Dapodik getRombonganBelajar endpoint.
     *
     * @return Collection<int, Group>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getRombonganBelajar');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows) || $rows === []) {
            return collect();
        }

        $items = array_is_list($rows) ? $rows : [$rows];
        $deduplicated = [];

        foreach ($items as $row) {
            if (! is_array($row) || Normalize::text($row['rombongan_belajar_id'] ?? null) === null) {
                continue;
            }

            $dto = Group::fromArray($row);

            if ($dto !== null) {
                $deduplicated[$dto->id] = $dto;
            }
        }

        return collect(array_values($deduplicated));
    }
}
