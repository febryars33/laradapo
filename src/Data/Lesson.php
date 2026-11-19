<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Lesson
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $uuid,
        public string $classroom,
        public ?string $subject,
        public ?string $staff,
        public ?string $root,
        public string $name,
        public int $hours,
        public ?string $status,
        public bool $synced,
        public array $attributes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(string $classroom, array $row): ?self
    {
        $uuid = Normalize::text($row['pembelajaran_id'] ?? null);
        $name = Normalize::text($row['nama_mata_pelajaran'] ?? null)
            ?? Normalize::text($row['mata_pelajaran_id_str'] ?? null);

        if ($uuid === null || $name === null) {
            return null;
        }

        $attributes = array_filter([
            'registration' => Normalize::text($row['ptk_terdaftar_id'] ?? null),
            'standard' => Normalize::text($row['mata_pelajaran_id_str'] ?? null),
            'codes' => array_filter([
                'status' => Normalize::text($row['status_di_kurikulum'] ?? null),
            ], static fn (mixed $v): bool => $v !== null),
        ], static fn (mixed $v): bool => $v !== null && $v !== []);

        return new self(
            uuid: $uuid,
            classroom: $classroom,
            subject: Normalize::text($row['mata_pelajaran_id'] ?? null),
            staff: Normalize::text($row['ptk_id'] ?? null),
            root: Normalize::text($row['induk_pembelajaran_id'] ?? null),
            name: $name,
            hours: Normalize::int($row['jam_mengajar_per_minggu'] ?? null) ?? 0,
            status: Normalize::text($row['status_di_kurikulum_str'] ?? null),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
            attributes: $attributes,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'uuid' => $this->uuid,
            'classroom' => $this->classroom,
            'subject' => $this->subject,
            'staff' => $this->staff,
            'root' => $this->root,
            'name' => $this->name,
            'hours' => $this->hours,
            'status' => $this->status,
            'synced' => $this->synced,
            'attributes' => $this->attributes === [] ? null : $this->attributes,
        ];
    }
}
