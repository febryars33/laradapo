<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Account;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Accounts
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Accounts resource fetcher.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Fetch and deduplicate Account DTOs from Dapodik getPengguna endpoint.
     *
     * @return Collection<int, Account>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getPengguna');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows) || $rows === []) {
            return collect();
        }

        $items = array_is_list($rows) ? $rows : [$rows];
        $deduplicated = [];

        foreach ($items as $row) {
            if (! is_array($row) || Normalize::text($row['pengguna_id'] ?? null) === null) {
                continue;
            }

            $dto = Account::fromArray($row);

            if ($dto !== null) {
                $deduplicated[$dto->id] = $dto;
            }
        }

        return collect(array_values($deduplicated));
    }
}
