<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Data;

use Snairbef\Laradapo\Support\Normalize;

final readonly class Group
{
    /**
     * @param  list<Member>  $members
     * @param  list<Lesson>  $lessons
     * @param  list<Course>  $courses
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public string $uuid,
        public ?string $staff,
        public ?Room $room,
        public string $name,
        public ?int $grade,
        public ?string $type,
        public ?string $semester,
        public bool $moving,
        public bool $synced,
        public array $members = [],
        public array $lessons = [],
        public array $courses = [],
        public array $attributes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromArray(array $row): self
    {
        $uuid = Normalize::text($row['rombongan_belajar_id'] ?? null) ?? '';
        $room = Room::fromArray($row);

        $members = [];
        $rawMembers = $row['anggota_rombel'] ?? [];
        if (is_array($rawMembers)) {
            foreach ($rawMembers as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $member = Member::fromArray($uuid, $item);
                if ($member !== null) {
                    $members[$member->pupil] = $member;
                }
            }
        }

        $lessons = [];
        $courses = [];
        $rawLessons = $row['pembelajaran'] ?? [];
        if (is_array($rawLessons)) {
            foreach ($rawLessons as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $lesson = Lesson::fromArray($uuid, $item);
                if ($lesson !== null) {
                    $lessons[$lesson->uuid] = $lesson;
                }

                $course = Course::fromArray($item);
                if ($course !== null) {
                    $courses[$course->code] = $course;
                }
            }
        }

        $codes = array_filter([
            'type' => Normalize::text($row['jenis_rombel'] ?? null),
            'curriculum' => Normalize::text($row['kurikulum_id'] ?? null),
            'major' => Normalize::text($row['jurusan_id'] ?? null),
            'grade' => Normalize::text($row['tingkat_pendidikan_id'] ?? null),
        ], static fn (mixed $v): bool => $v !== null);

        $attributes = array_filter([
            'curriculum' => Normalize::text($row['kurikulum_id_str'] ?? null),
            'major' => Normalize::text($row['jurusan_id_str'] ?? null),
            'homeroom' => Normalize::upper($row['ptk_id_str'] ?? null),
            'extracurricular' => Normalize::text($row['nm_ekskul'] ?? null),
            'decree' => Normalize::text($row['sk_ekskul'] ?? null),
            'codes' => $codes === [] ? null : $codes,
        ], static fn (mixed $v): bool => $v !== null);

        return new self(
            uuid: $uuid,
            staff: Normalize::text($row['ptk_id'] ?? null),
            room: $room,
            name: Normalize::text($row['nama'] ?? null) ?? $uuid,
            grade: Normalize::int($row['tingkat_pendidikan_id'] ?? null),
            type: Normalize::text($row['jenis_rombel_str'] ?? null),
            semester: Normalize::text($row['semester_id'] ?? null),
            moving: Normalize::bool($row['moving_class'] ?? false),
            synced: Normalize::bool($row['is_sync_to_server'] ?? false),
            members: array_values($members),
            lessons: array_values($lessons),
            courses: array_values($courses),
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
            'staff' => $this->staff,
            'space' => $this->room?->uuid,
            'name' => $this->name,
            'grade' => $this->grade,
            'type' => $this->type,
            'semester' => $this->semester,
            'moving' => $this->moving,
            'synced' => $this->synced,
            'attributes' => $this->attributes === [] ? null : $this->attributes,
        ];
    }
}
