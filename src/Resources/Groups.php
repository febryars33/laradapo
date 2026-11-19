<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Group;

final readonly class Groups
{
    public function __construct(
        private Transport $transport,
    ) {}

    /**
     * @return Collection<int, Group>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getRombonganBelajar');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows)) {
            return collect();
        }

        if (isset($rows['rombongan_belajar_id'])) {
            $rows = [$rows];
        }

        return collect($rows)
            ->filter(static fn (mixed $row): bool => is_array($row) && ! empty($row['rombongan_belajar_id']))
            ->map(static fn (array $row): Group => Group::fromArray($row))
            ->values();
    }
}
