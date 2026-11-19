<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Actions\Sync;

use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Student as StudentData;
use Snairbef\Laradapo\Events\Synced;
use Snairbef\Laradapo\Models\Student as StudentModel;
use Snairbef\Laradapo\Resources\Students as StudentsResource;
use Snairbef\Laradapo\Support\Persist;

final readonly class Students
{
    public function __construct(
        private Transport $transport,
    ) {}

    public function execute(): int
    {
        $items = (new StudentsResource($this->transport))->get();

        if ($items->isEmpty()) {
            Synced::dispatch('students', 0);

            return 0;
        }

        $count = (new Persist)->upsert(
            model: StudentModel::class,
            rows: $items->map(static fn (StudentData $student): array => $student->toDatabase()),
            unique: ['uuid'],
            update: [
                'registration',
                'classroom',
                'member',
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
                'enrolled',
                'origin',
                'synced',
                'attributes',
            ],
            json: ['attributes'],
        );

        Synced::dispatch('students', $count);

        return $count;
    }
}
