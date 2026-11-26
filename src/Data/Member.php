<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Member
{
    /**
     * Membership UUID from Dapodik (anggota_rombel_id).
     */
    public string $id;

    /**
     * Study group UUID (rombongan_belajar_id).
     */
    public string $groupId;

    /**
     * Student UUID (peserta_didik_id).
     */
    public string $studentId;

    /**
     * Admission type label (jenis_pendaftaran_id_str).
     */
    public ?string $admission;

    /**
     * Sync status to Dapodik server.
     */
    public bool $synced;

    /**
     * Create a new Member DTO instance.
     */
    public function __construct(
        string $id,
        string $groupId,
        string $studentId,
        ?string $admission,
        bool $synced,
    ) {
        $this->id = $id;
        $this->groupId = $groupId;
        $this->studentId = $studentId;
        $this->admission = $admission;
        $this->synced = $synced;
    }

    /**
     * Build a Member DTO from a raw anggota_rombel row.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(string $groupId, array $row): ?self
    {
        $id = Normalize::text($row['anggota_rombel_id'] ?? null);
        $studentId = Normalize::text($row['peserta_didik_id'] ?? null);

        if ($id === null || $studentId === null) {
            return null;
        }

        return new self(
            id: $id,
            groupId: $groupId,
            studentId: $studentId,
            admission: Normalize::text($row['jenis_pendaftaran_id_str'] ?? null),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
        );
    }

    /**
     * Transform DTO into database column values.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->groupId,
            'student_id' => $this->studentId,
            'admission' => $this->admission,
            'synced' => $this->synced,
        ];
    }
}
