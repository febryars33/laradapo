<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Course
{
    /**
     * Course code from Dapodik (mata_pelajaran_id).
     */
    public string $code;

    /**
     * Course display name.
     */
    public string $name;

    /**
     * Create a new Course DTO instance.
     */
    public function __construct(string $code, string $name)
    {
        $this->code = $code;
        $this->name = $name;
    }

    /**
     * Build a Course DTO from a raw pembelajaran row.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        $code = Normalize::text($row['mata_pelajaran_id'] ?? null);
        $name = Normalize::text($row['mata_pelajaran_id_str'] ?? null)
            ?? Normalize::text($row['nama_mata_pelajaran'] ?? null);

        if ($code === null || $name === null) {
            return null;
        }

        return new self(code: $code, name: $name);
    }

    /**
     * Transform DTO into database column values.
     *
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
