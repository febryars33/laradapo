<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Course as CourseData;
use Snairbef\Laradapo\Data\Group as GroupData;
use Snairbef\Laradapo\Data\Lesson as LessonData;
use Snairbef\Laradapo\Data\Member as MemberData;
use Snairbef\Laradapo\Data\Room as RoomData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Course as CourseModel;
use Snairbef\Laradapo\Models\Group as GroupModel;
use Snairbef\Laradapo\Models\Lesson as LessonModel;
use Snairbef\Laradapo\Models\Member as MemberModel;
use Snairbef\Laradapo\Models\Room as RoomModel;
use Snairbef\Laradapo\Resources\Groups as GroupsResource;
use Snairbef\Laradapo\Support\Persist;

final readonly class Groups
{
    public function __construct(
        private Transport $transport,
    ) {}

    public function execute(): int
    {
        $items = (new GroupsResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('groups', 0);

            return 0;
        }

        $persist = new Persist;

        $count = DB::transaction(function () use ($items, $persist): int {
            $roomRows = $items
                ->map(static fn (GroupData $group): ?RoomData => $group->room)
                ->filter()
                ->unique(static fn (RoomData $room): string => $room->uuid)
                ->map(static fn (RoomData $room): array => $room->toDatabase())
                ->values();

            $groupRows = $items->map(static fn (GroupData $group): array => $group->toDatabase());

            $courseRows = $items
                ->flatMap(static fn (GroupData $group): array => $group->courses)
                ->unique(static fn (CourseData $course): string => $course->code)
                ->map(static fn (CourseData $course): array => $course->toDatabase())
                ->values();

            $lessonDtos = $items
                ->flatMap(static fn (GroupData $group): array => $group->lessons)
                ->unique(static fn (LessonData $lesson): string => $lesson->uuid)
                ->values();

            $memberDtos = $items
                ->flatMap(static fn (GroupData $group): array => $group->members)
                ->unique(static fn (MemberData $member): string => $member->uuid)
                ->values();

            $persist->upsert(
                model: RoomModel::class,
                rows: $roomRows,
                unique: ['uuid'],
                update: ['name'],
            );

            $synced = $persist->upsert(
                model: GroupModel::class,
                rows: $groupRows,
                unique: ['uuid'],
                update: ['staff', 'space', 'name', 'grade', 'type', 'semester', 'moving', 'synced', 'attributes'],
                json: ['attributes'],
            );

            $persist->upsert(
                model: CourseModel::class,
                rows: $courseRows,
                unique: ['code'],
                update: ['name'],
            );

            $persist->upsert(
                model: LessonModel::class,
                rows: $lessonDtos->map(static fn (LessonData $lesson): array => $lesson->toDatabase()),
                unique: ['uuid'],
                update: ['classroom', 'subject', 'staff', 'root', 'name', 'hours', 'status', 'synced', 'attributes'],
                json: ['attributes'],
            );

            $persist->upsert(
                model: MemberModel::class,
                rows: $memberDtos->map(static fn (MemberData $member): array => $member->toDatabase()),
                unique: ['uuid'],
                update: ['classroom', 'pupil', 'admission', 'synced'],
            );

            $groupUuids = $items->pluck('uuid')->all();

            LessonModel::query()
                ->whereIn('classroom', $groupUuids)
                ->when(
                    $lessonDtos->isNotEmpty(),
                    fn ($query) => $query->whereNotIn('uuid', $lessonDtos->pluck('uuid')->all()),
                )
                ->delete();

            MemberModel::query()
                ->whereIn('classroom', $groupUuids)
                ->when(
                    $memberDtos->isNotEmpty(),
                    fn ($query) => $query->whereNotIn('uuid', $memberDtos->pluck('uuid')->all()),
                )
                ->delete();

            return $synced;
        });

        Synced::dispatch('groups', $count);

        return $count;
    }
}
