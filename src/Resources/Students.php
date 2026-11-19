<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Resources;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Student;
use Snairbef\Laradapo\Support\Normalize;

final readonly class Students
{
    public function __construct(
        private Transport $transport,
    ) {}

    /**
     * @return Collection<int, Student>
     */
    public function get(): Collection
    {
        $response = $this->transport->get('/WebService/getPesertaDidik');
        $rows = $response['rows'] ?? [];

        if (! is_array($rows)) {
            return collect();
        }

        if (isset($rows['peserta_didik_id']) || isset($rows['registrasi_id'])) {
            $rows = [$rows];
        }

        return collect($rows)
            ->filter(static fn (mixed $row): bool => is_array($row) && Normalize::text($row['peserta_didik_id'] ?? null) !== null)
            ->map(static fn (array $row): Student => Student::fromArray($row))
            ->unique(static fn (Student $student): string => $student->uuid)
            ->values();
    }
}
