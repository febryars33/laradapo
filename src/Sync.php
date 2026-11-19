<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Snairbef\Laradapo\Actions\Sync\Groups;
use Snairbef\Laradapo\Actions\Sync\Schools;
use Snairbef\Laradapo\Actions\Sync\Staff;
use Snairbef\Laradapo\Actions\Sync\Students;
use Snairbef\Laradapo\Contracts\Transport;

final readonly class Sync
{
    public function __construct(
        private Transport $transport,
    ) {}

    public function schools(): int
    {
        return (new Schools($this->transport))->execute();
    }

    public function staff(): int
    {
        return (new Staff($this->transport))->execute();
    }

    public function students(): int
    {
        return (new Students($this->transport))->execute();
    }

    /**
     * @return array<string, int>
     */
    public function all(): array
    {
        return [
            'schools' => $this->schools(),
            'staff' => $this->staff(),
            'groups' => $this->groups(),
            'students' => $this->students(),
        ];
    }

    public function groups(): int
    {
        return (new Groups($this->transport))->execute();
    }
}
