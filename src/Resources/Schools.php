<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\School;
use Snairbef\Laradapo\Exceptions\LaradapoException;

final readonly class Schools
{
    private const ENDPOINT = '/WebService/getSekolah';

    public function __construct(
        private Transport $transport,
    ) {}

    /**
     * @return Collection<int, School>
     */
    public function get(): Collection
    {
        $payload = $this->transport->get(self::ENDPOINT);
        $rows = $payload['rows'] ?? null;

        if (! is_array($rows) || $rows === []) {
            return collect();
        }

        /** @var array<int, array<string, mixed>> $items */
        $items = array_is_list($rows) ? $rows : [$rows];

        return collect($items)->map(function (mixed $row): School {
            if (! is_array($row)) {
                throw LaradapoException::invalid(self::ENDPOINT, 'Each school entry must be a JSON object.');
            }

            /** @var array<string, mixed> $row */
            return School::from($row);
        });
    }

    public function first(): ?School
    {
        return $this->get()->first();
    }
}
