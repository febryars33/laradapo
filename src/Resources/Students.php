<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Student;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Students
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Students resource fetcher.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Fetch and deduplicate Student DTOs from Dapodik getPesertaDidik endpoint.
     *
     * @return Collection<int, Student>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getPesertaDidik');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows) || $rows === []) {
            return collect();
        }

        $items = array_is_list($rows) ? $rows : [$rows];
        $deduplicated = [];

        foreach ($items as $row) {
            if (! is_array($row) || Normalize::text($row['peserta_didik_id'] ?? null) === null) {
                continue;
            }

            $dto = Student::fromArray($row);

            if ($dto !== null) {
                $deduplicated[$dto->id] = $dto;
            }
        }

        return collect(array_values($deduplicated));
    }
}
