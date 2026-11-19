<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Room
{
    public function __construct(
        public string $uuid,
        public string $name,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        $uuid = Normalize::text($row['id_ruang'] ?? null);
        $name = Normalize::text($row['id_ruang_str'] ?? null);

        if ($uuid === null || $name === null) {
            return null;
        }

        return new self(uuid: $uuid, name: $name);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
        ];
    }
}
