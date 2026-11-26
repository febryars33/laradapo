<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\School;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Schools
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Schools resource fetcher.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Fetch and normalize school DTOs from Dapodik Web Service.
     *
     * @return Collection<int, School>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getSekolah');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows) || $rows === []) {
            return collect();
        }

        /** @var list<mixed> $items */
        $items = array_is_list($rows) ? $rows : [$rows];

        return collect($items)
            ->filter(static fn (mixed $row): bool => is_array($row) && Normalize::text($row['sekolah_id'] ?? null) !== null)
            ->map(
                /**
                 * @param  array<string, mixed>  $row
                 */
                static fn (array $row): ?School => School::fromArray($row),
            )
            ->filter()
            ->values();
    }
}
