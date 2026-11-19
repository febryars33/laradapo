<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Account
{
    public function __construct(
        public string $uuid,
        public ?string $owner,
        public ?string $institution,
        public ?string $pupil,
        public ?string $email,
        public ?string $role,
        public bool $synced,
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): self
    {
        $uuid = Normalize::text($row['pengguna_id'] ?? null) ?? '';
        $ptk = Normalize::text($row['ptk_id'] ?? null);
        $student = Normalize::text($row['peserta_didik_id'] ?? null);

        return new self(
            uuid: $uuid,
            owner: $student === null ? ($ptk ?? ($uuid !== '' ? $uuid : null)) : $ptk,
            institution: Normalize::text($row['sekolah_id'] ?? null),
            pupil: $student,
            email: Normalize::lower($row['username'] ?? null),
            role: Normalize::text($row['peran_id_str'] ?? null),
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
            'owner' => $this->owner,
            'institution' => $this->institution,
            'pupil' => $this->pupil,
            'email' => $this->email,
            'role' => $this->role,
            'synced' => $this->synced,
        ];
    }
}
