<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Member
{
    public function __construct(
        public string $uuid,
        public string $classroom,
        public string $pupil,
        public ?string $admission,
        public bool $synced,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(string $classroom, array $row): ?self
    {
        $uuid = Normalize::text($row['anggota_rombel_id'] ?? null);
        $pupil = Normalize::text($row['peserta_didik_id'] ?? null);

        if ($uuid === null || $pupil === null) {
            return null;
        }

        return new self(
            uuid: $uuid,
            classroom: $classroom,
            pupil: $pupil,
            admission: Normalize::text($row['jenis_pendaftaran_id_str'] ?? null),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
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
            'pupil' => $this->pupil,
            'admission' => $this->admission,
            'synced' => $this->synced,
        ];
    }
}
