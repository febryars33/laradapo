<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Illuminate\Support\Facades\DB;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Student as StudentData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Student as StudentModel;
use Snairbef\Laradapo\Resources\Students as StudentsResource;

final readonly class Student
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Student sync action.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Synchronize student records from getPesertaDidik into database.
     */
    public function execute(): int
    {
        $items = (new StudentsResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('students', 0);

            return 0;
        }

        $table = (new StudentModel)->getTable();
        $chunkSize = max(1, (int) config('dapodik.chunk', 250));
        $now = now();

        $rows = $items
            ->map(static function (StudentData $student) use ($now): array {
                $data = $student->toDatabase();

                return [
                    'id' => $data['id'],
                    'registration_id' => $data['registration_id'],
                    'group_id' => $data['group_id'],
                    'name' => $data['name'],
                    'nisn' => $data['nisn'],
                    'nipd' => $data['nipd'],
                    'nik' => $data['nik'],
                    'gender' => $data['gender'],
                    'birthplace' => $data['birthplace'],
                    'birthdate' => $data['birthdate'],
                    'religion' => $data['religion'],
                    'address' => $data['address'],
                    'phone' => $data['phone'],
                    'email' => $data['email'],
                    'father' => $data['father'],
                    'mother' => $data['mother'],
                    'guardian' => $data['guardian'],
                    'grade' => $data['grade'],
                    'semester' => $data['semester'],
                    'enrolled_at' => $data['enrolled_at'],
                    'origin' => $data['origin'],
                    'synced' => $data['synced'],
                    'attributes' => $data['attributes'] === null
                        ? null
                        : json_encode($data['attributes'], JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->all();

        $count = DB::transaction(static function () use ($table, $rows, $chunkSize): int {
            foreach (array_chunk($rows, $chunkSize) as $chunk) {
                DB::table($table)->upsert(
                    $chunk,
                    ['id'],
                    [
                        'registration_id',
                        'group_id',
                        'name',
                        'nisn',
                        'nipd',
                        'nik',
                        'gender',
                        'birthplace',
                        'birthdate',
                        'religion',
                        'address',
                        'phone',
                        'email',
                        'father',
                        'mother',
                        'guardian',
                        'grade',
                        'semester',
                        'enrolled_at',
                        'origin',
                        'synced',
                        'attributes',
                        'updated_at',
                    ],
                );
            }

            return count($rows);
        });

        Synced::dispatch('students', $count);

        return $count;
    }
}
