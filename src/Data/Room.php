<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Room
{
    /**
     * Room UUID from Dapodik (id_ruang).
     */
    public string $id;

    /**
     * Room code (kode_ruang).
     */
    public ?string $code;

    /**
     * Room name (nama_ruang).
     */
    public string $name;

    /**
     * Facility kind identifier (jenis_prasarana_id).
     */
    public ?string $kindId;

    /**
     * Facility kind label (jenis_prasarana_id_str).
     */
    public ?string $kind;

    /**
     * Floor number (lantai_ke).
     */
    public ?int $floor;

    /**
     * Room length (panjang).
     */
    public ?string $length;

    /**
     * Room width (lebar).
     */
    public ?string $width;

    /**
     * Damage score (nilai_kerusakan).
     */
    public ?string $damageScore;

    /**
     * Damage status label (kriteria_kerusakan).
     */
    public ?string $damageStatus;

    /**
     * Sync status to Dapodik server.
     */
    public bool $synced;

    /**
     * Additional building and registration attributes.
     *
     * @var array<string, mixed>|null
     */
    public ?array $attributes;

    /**
     * Create a new Room DTO instance.
     *
     * @param  array<string, mixed>|null  $attributes
     */
    public function __construct(
        string $id,
        ?string $code,
        string $name,
        ?string $kindId,
        ?string $kind,
        ?int $floor,
        ?string $length,
        ?string $width,
        ?string $damageScore,
        ?string $damageStatus,
        bool $synced,
        ?array $attributes = null,
    ) {
        $this->id = $id;
        $this->code = $code;
        $this->name = $name;
        $this->kindId = $kindId;
        $this->kind = $kind;
        $this->floor = $floor;
        $this->length = $length;
        $this->width = $width;
        $this->damageScore = $damageScore;
        $this->damageStatus = $damageStatus;
        $this->synced = $synced;
        $this->attributes = $attributes;
    }

    /**
     * Build a Room DTO from a raw ruang object inside getPrasarana.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $context
     */
    public static function fromArray(array $row, array $context = []): ?self
    {
        $id = Normalize::text($row['id_ruang'] ?? null);
        $name = Normalize::text($row['nama_ruang'] ?? null);

        if ($id === null || $name === null) {
            return null;
        }

        $attributes = array_filter([
            'registration_code' => Normalize::text($row['registrasi_ruang'] ?? null),
            'building_id' => Normalize::text($context['building_id'] ?? null),
            'building_name' => Normalize::text($context['building_name'] ?? null),
            'land_id' => Normalize::text($context['land_id'] ?? null),
        ], static fn (mixed $value): bool => $value !== null);

        return new self(
            id: $id,
            code: Normalize::text($row['kode_ruang'] ?? null),
            name: $name,
            kindId: Normalize::text($row['jenis_prasarana_id'] ?? null),
            kind: Normalize::text($row['jenis_prasarana_id_str'] ?? null),
            floor: Normalize::int($row['lantai_ke'] ?? null),
            length: Normalize::text($row['panjang'] ?? null),
            width: Normalize::text($row['lebar'] ?? null),
            damageScore: Normalize::text($row['nilai_kerusakan'] ?? null),
            damageStatus: Normalize::text($row['kriteria_kerusakan'] ?? null),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
            attributes: $attributes === [] ? null : $attributes,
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
            'code' => $this->code,
            'name' => $this->name,
            'kind_id' => $this->kindId,
            'kind' => $this->kind,
            'floor' => $this->floor,
            'length' => $this->length,
            'width' => $this->width,
            'damage_score' => $this->damageScore,
            'damage_status' => $this->damageStatus,
            'synced' => $this->synced,
            'attributes' => $this->attributes,
        ];
    }
}
