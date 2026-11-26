<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Course as CourseData;
use Snairbef\Laradapo\Data\Group as GroupData;
use Snairbef\Laradapo\Data\Lesson as LessonData;
use Snairbef\Laradapo\Data\Member as MemberData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Course as CourseModel;
use Snairbef\Laradapo\Models\Group as GroupModel;
use Snairbef\Laradapo\Models\Lesson as LessonModel;
use Snairbef\Laradapo\Models\Member as MemberModel;
use Snairbef\Laradapo\Resources\Groups as GroupsResource;

final readonly class Group
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Group sync action.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Synchronize study groups, harvested courses, lessons, and members.
     */
    public function execute(): int
    {
        $items = (new GroupsResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('groups', 0);

            return 0;
        }

        $groupTable = (new GroupModel)->getTable();
        $courseTable = (new CourseModel)->getTable();
        $lessonTable = (new LessonModel)->getTable();
        $memberTable = (new MemberModel)->getTable();
        $chunkSize = max(1, (int) config('dapodik.chunk', 250));
        $now = now();

        $groupIds = [];
        $groupRows = [];
        $courseMap = [];
        $lessonRows = [];
        $activeLessonIds = [];
        $memberRows = [];
        $activeMemberIds = [];

        foreach ($items as $group) {
            /** @var GroupData $group */
            $data = $group->toDatabase();
            $groupIds[] = $group->id;

            $groupRows[] = [
                'id' => $data['id'],
                'teacher_id' => $data['teacher_id'],
                'room_id' => $data['room_id'],
                'name' => $data['name'],
                'grade' => $data['grade'],
                'type' => $data['type'],
                'semester' => $data['semester'],
                'moving' => $data['moving'],
                'synced' => $data['synced'],
                'attributes' => $data['attributes'] === null
                    ? null
                    : json_encode($data['attributes'], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            foreach ($group->courses as $course) {
                /** @var CourseData $course */
                $courseData = $course->toDatabase();
                $courseMap[$course->code] = [
                    'code' => $courseData['code'],
                    'name' => $courseData['name'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($group->lessons as $lesson) {
                /** @var LessonData $lesson */
                $lessonData = $lesson->toDatabase();
                $activeLessonIds[] = $lesson->id;
                $lessonRows[] = [
                    'id' => $lessonData['id'],
                    'group_id' => $lessonData['group_id'],
                    'course_code' => $lessonData['course_code'],
                    'teacher_id' => $lessonData['teacher_id'],
                    'parent_id' => $lessonData['parent_id'],
                    'name' => $lessonData['name'],
                    'hours' => $lessonData['hours'],
                    'status' => $lessonData['status'],
                    'synced' => $lessonData['synced'],
                    'attributes' => $lessonData['attributes'] === null
                        ? null
                        : json_encode($lessonData['attributes'], JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($group->members as $member) {
                /** @var MemberData $member */
                $memberData = $member->toDatabase();
                $activeMemberIds[] = $member->id;
                $memberRows[] = [
                    'id' => $memberData['id'],
                    'group_id' => $memberData['group_id'],
                    'student_id' => $memberData['student_id'],
                    'admission' => $memberData['admission'],
                    'synced' => $memberData['synced'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $courseRows = array_values($courseMap);

        $count = DB::transaction(static function () use (
            $groupTable,
            $courseTable,
            $lessonTable,
            $memberTable,
            $chunkSize,
            $groupIds,
            $groupRows,
            $courseRows,
            $lessonRows,
            $activeLessonIds,
            $memberRows,
            $activeMemberIds,
        ): int {
            foreach (array_chunk($groupRows, $chunkSize) as $chunk) {
                DB::table($groupTable)->upsert(
                    $chunk,
                    ['id'],
                    [
                        'teacher_id',
                        'room_id',
                        'name',
                        'grade',
                        'type',
                        'semester',
                        'moving',
                        'synced',
                        'attributes',
                        'updated_at',
                    ],
                );
            }

            foreach (array_chunk($courseRows, $chunkSize) as $chunk) {
                DB::table($courseTable)->upsert(
                    $chunk,
                    ['code'],
                    ['name', 'updated_at'],
                );
            }

            foreach (array_chunk($lessonRows, $chunkSize) as $chunk) {
                DB::table($lessonTable)->upsert(
                    $chunk,
                    ['id'],
                    [
                        'group_id',
                        'course_code',
                        'teacher_id',
                        'parent_id',
                        'name',
                        'hours',
                        'status',
                        'synced',
                        'attributes',
                        'updated_at',
                    ],
                );
            }

            if ($groupIds !== []) {
                $lessonQuery = DB::table($lessonTable)->whereIn('group_id', $groupIds);
                if ($activeLessonIds !== []) {
                    $lessonQuery->whereNotIn('id', $activeLessonIds);
                }
                $lessonQuery->delete();
            }

            foreach (array_chunk($memberRows, $chunkSize) as $chunk) {
                DB::table($memberTable)->upsert(
                    $chunk,
                    ['id'],
                    ['group_id', 'student_id', 'admission', 'synced', 'updated_at'],
                );
            }

            if ($groupIds !== []) {
                $memberQuery = DB::table($memberTable)->whereIn('group_id', $groupIds);
                if ($activeMemberIds !== []) {
                    $memberQuery->whereNotIn('id', $activeMemberIds);
                }
                $memberQuery->delete();
            }

            return count($groupRows);
        });

        Synced::dispatch('groups', $count);

        return $count;
    }
}
