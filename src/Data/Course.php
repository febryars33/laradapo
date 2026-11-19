<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Course
{
    public function __construct(
        public string $code,
        public string $name,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        $code = Normalize::text($row['mata_pelajaran_id'] ?? null);
        $name = Normalize::text($row['nama_mata_pelajaran'] ?? null)
            ?? Normalize::text($row['mata_pelajaran_id_str'] ?? null);

        if ($code === null || $name === null) {
            return null;
        }

        return new self(code: $code, name: $name);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
        ];
    }
}
