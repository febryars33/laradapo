<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Group
{
    /**
     * Group UUID from Dapodik (rombongan_belajar_id).
     */
    public string $id;

    /**
     * Homeroom teacher UUID (ptk_id).
     */
    public ?string $teacherId;

    /**
     * Assigned room UUID (id_ruang).
     */
    public ?string $roomId;

    /**
     * Study group name.
     */
    public string $name;

    /**
     * Grade level integer.
     */
    public ?int $grade;

    /**
     * Group type label (jenis_rombel_str).
     */
    public ?string $type;

    /**
     * Active semester ID (e.g., 20261).
     */
    public ?string $semester;

    /**
     * Moving class flag.
     */
    public bool $moving;

    /**
     * Sync status to Dapodik server.
     */
    public bool $synced;

    /**
     * Harvested courses for this group.
     *
     * @var list<Course>
     */
    public array $courses;

    /**
     * Harvested lessons for this group.
     *
     * @var list<Lesson>
     */
    public array $lessons;

    /**
     * Harvested members for this group.
     *
     * @var list<Member>
     */
    public array $members;

    /**
     * Additional group attributes and reference codes.
     *
     * @var array<string, mixed>|null
     */
    public ?array $attributes;

    /**
     * Create a new Group DTO instance.
     *
     * @param  list<Course>  $courses
     * @param  list<Lesson>  $lessons
     * @param  list<Member>  $members
     * @param  array<string, mixed>|null  $attributes
     */
    public function __construct(
        string $id,
        ?string $teacherId,
        ?string $roomId,
        string $name,
        ?int $grade,
        ?string $type,
        ?string $semester,
        bool $moving,
        bool $synced,
        array $courses = [],
        array $lessons = [],
        array $members = [],
        ?array $attributes = null,
    ) {
        $this->id = $id;
        $this->teacherId = $teacherId;
        $this->roomId = $roomId;
        $this->name = $name;
        $this->grade = $grade;
        $this->type = $type;
        $this->semester = $semester;
        $this->moving = $moving;
        $this->synced = $synced;
        $this->courses = $courses;
        $this->lessons = $lessons;
        $this->members = $members;
        $this->attributes = $attributes;
    }

    /**
     * Build a Group DTO along with its nested courses, lessons, and members.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): ?self
    {
        $id = Normalize::text($row['rombongan_belajar_id'] ?? null);
        $name = Normalize::text($row['nama'] ?? null);

        if ($id === null || $name === null) {
            return null;
        }

        $courses = [];
        $lessons = [];
        $rawLessons = $row['pembelajaran'] ?? [];

        if (is_array($rawLessons)) {
            foreach ($rawLessons as $rawLesson) {
                if (! is_array($rawLesson)) {
                    continue;
                }

                $course = Course::fromArray($rawLesson);
                if ($course !== null) {
                    $courses[$course->code] = $course;
                }

                $lesson = Lesson::fromArray($id, $rawLesson);
                if ($lesson !== null) {
                    $lessons[$lesson->id] = $lesson;
                }
            }
        }

        $members = [];
        $rawMembers = $row['anggota_rombel'] ?? [];

        if (is_array($rawMembers)) {
            foreach ($rawMembers as $rawMember) {
                if (! is_array($rawMember)) {
                    continue;
                }

                $member = Member::fromArray($id, $rawMember);
                if ($member !== null) {
                    $members[$member->id] = $member;
                }
            }
        }

        $attributes = array_filter([
            'curriculum' => Normalize::text($row['kurikulum_id_str'] ?? null),
            'major' => Normalize::text($row['jurusan_id_str'] ?? null),
            'codes' => array_filter([
                'type' => Normalize::text($row['jenis_rombel'] ?? null),
                'curriculum' => Normalize::text($row['kurikulum_id'] ?? null),
                'major' => Normalize::text($row['jurusan_id'] ?? null),
            ], static fn (mixed $value): bool => $value !== null),
        ], static fn (mixed $value): bool => $value !== null && $value !== []);

        return new self(
            id: $id,
            teacherId: Normalize::text($row['ptk_id'] ?? null),
            roomId: Normalize::text($row['id_ruang'] ?? null),
            name: $name,
            grade: Normalize::int($row['tingkat_pendidikan_id'] ?? null),
            type: Normalize::text($row['jenis_rombel_str'] ?? null),
            semester: Normalize::text($row['semester_id'] ?? null),
            moving: Normalize::bool($row['moving_class'] ?? false),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
            courses: array_values($courses),
            lessons: array_values($lessons),
            members: array_values($members),
            attributes: $attributes === [] ? null : $attributes,
        );
    }

    /**
     * Transform DTO into database column values for the groups table.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(): array
    {
        return [
            'id' => $this->id,
            'teacher_id' => $this->teacherId,
            'room_id' => $this->roomId,
            'name' => $this->name,
            'grade' => $this->grade,
            'type' => $this->type,
            'semester' => $this->semester,
            'moving' => $this->moving,
            'synced' => $this->synced,
            'attributes' => $this->attributes,
        ];
    }
}
