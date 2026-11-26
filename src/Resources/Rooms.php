<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Room;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Rooms
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Rooms resource fetcher.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Extract and normalize Room DTOs from nested land -> building -> ruang structure.
     *
     * @return Collection<int, Room>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getPrasarana');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows) || $rows === []) {
            return collect();
        }

        $items = array_is_list($rows) ? $rows : [$rows];
        $rooms = [];

        foreach ($items as $land) {
            if (! is_array($land)) {
                continue;
            }

            $landId = Normalize::text($land['id_tanah'] ?? null);
            $buildings = $land['bangunan'] ?? [];

            if (! is_array($buildings)) {
                continue;
            }

            foreach ($buildings as $building) {
                if (! is_array($building)) {
                    continue;
                }

                $buildingContext = [
                    'land_id' => $landId,
                    'building_id' => Normalize::text($building['id_bangunan'] ?? null),
                    'building_name' => Normalize::text($building['nama'] ?? null),
                ];

                $spaces = $building['ruang'] ?? [];

                if (! is_array($spaces)) {
                    continue;
                }

                foreach ($spaces as $space) {
                    if (! is_array($space)) {
                        continue;
                    }

                    $dto = Room::fromArray($space, $buildingContext);

                    if ($dto !== null) {
                        $rooms[$dto->id] = $dto;
                    }
                }
            }
        }

        return collect(array_values($rooms));
    }
}
