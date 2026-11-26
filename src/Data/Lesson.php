<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Lesson
{
    /**
     * Lesson UUID from Dapodik (pembelajaran_id).
     */
    public string $id;

    /**
     * Study group UUID (rombongan_belajar_id).
     */
    public string $groupId;

    /**
     * Course code (mata_pelajaran_id).
     */
    public ?string $courseCode;

    /**
     * Assigned teacher UUID (ptk_id).
     */
    public ?string $teacherId;

    /**
     * Parent lesson UUID (induk_pembelajaran_id).
     */
    public ?string $parentId;

    /**
     * Lesson name in the study group.
     */
    public string $name;

    /**
     * Weekly teaching hours.
     */
    public int $hours;

    /**
     * Curriculum status label.
     */
    public ?string $status;

    /**
     * Sync status to Dapodik server.
     */
    public bool $synced;

    /**
     * Additional lesson metadata and codes.
     *
     * @var array<string, mixed>|null
     */
    public ?array $attributes;

    /**
     * Create a new Lesson DTO instance.
     *
     * @param  array<string, mixed>|null  $attributes
     */
    public function __construct(
        string $id,
        string $groupId,
        ?string $courseCode,
        ?string $teacherId,
        ?string $parentId,
        string $name,
        int $hours,
        ?string $status,
        bool $synced,
        ?array $attributes = null,
    ) {
        $this->id = $id;
        $this->groupId = $groupId;
        $this->courseCode = $courseCode;
        $this->teacherId = $teacherId;
        $this->parentId = $parentId;
        $this->name = $name;
        $this->hours = $hours;
        $this->status = $status;
        $this->synced = $synced;
        $this->attributes = $attributes;
    }

    /**
     * Build a Lesson DTO from a raw pembelajaran row.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(string $groupId, array $row): ?self
    {
        $id = Normalize::text($row['pembelajaran_id'] ?? null);
        $name = Normalize::text($row['nama_mata_pelajaran'] ?? null)
            ?? Normalize::text($row['mata_pelajaran_id_str'] ?? null);

        if ($id === null || $name === null) {
            return null;
        }

        $attributes = array_filter([
            'assignment_id' => Normalize::text($row['ptk_terdaftar_id'] ?? null),
            'course_name' => Normalize::text($row['mata_pelajaran_id_str'] ?? null),
            'codes' => array_filter([
                'status' => Normalize::text($row['status_di_kurikulum'] ?? null),
            ], static fn (mixed $value): bool => $value !== null),
        ], static fn (mixed $value): bool => $value !== null && $value !== []);

        return new self(
            id: $id,
            groupId: $groupId,
            courseCode: Normalize::text($row['mata_pelajaran_id'] ?? null),
            teacherId: Normalize::text($row['ptk_id'] ?? null),
            parentId: Normalize::text($row['induk_pembelajaran_id'] ?? null),
            name: $name,
            hours: Normalize::int($row['jam_mengajar_per_minggu'] ?? null) ?? 0,
            status: Normalize::text($row['status_di_kurikulum_str'] ?? null),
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
            'group_id' => $this->groupId,
            'course_code' => $this->courseCode,
            'teacher_id' => $this->teacherId,
            'parent_id' => $this->parentId,
            'name' => $this->name,
            'hours' => $this->hours,
            'status' => $this->status,
            'synced' => $this->synced,
            'attributes' => $this->attributes,
        ];
    }
}
