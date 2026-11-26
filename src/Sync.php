<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Snairbef\Laradapo\Actions\Sync\Account;
use Snairbef\Laradapo\Actions\Sync\Group;
use Snairbef\Laradapo\Actions\Sync\Room;
use Snairbef\Laradapo\Actions\Sync\School;
use Snairbef\Laradapo\Actions\Sync\Staff;
use Snairbef\Laradapo\Actions\Sync\Student;
use Snairbef\Laradapo\Contracts\Transport;

final readonly class Sync
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new synchronous sync runner.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Synchronize school master data.
     */
    public function school(): int
    {
        return (new School($this->transport))->execute();
    }

    /**
     * Synchronize room/facility master data.
     */
    public function rooms(): int
    {
        return (new Room($this->transport))->execute();
    }

    /**
     * Synchronize GTK staff master data.
     */
    public function staff(): int
    {
        return (new Staff($this->transport))->execute();
    }

    /**
     * Synchronize student master data.
     */
    public function students(): int
    {
        return (new Student($this->transport))->execute();
    }

    /**
     * Synchronize study groups along with courses, lessons, and members.
     */
    public function groups(): int
    {
        return (new Group($this->transport))->execute();
    }

    /**
     * Synchronize Dapodik accounts.
     */
    public function accounts(): int
    {
        return (new Account($this->transport))->execute();
    }

    /**
     * Execute all sync steps in strict Master -> Child order.
     *
     * @return array<string, int>
     */
    public function all(): array
    {
        return [
            'school' => $this->school(),
            'rooms' => $this->rooms(),
            'staff' => $this->staff(),
            'students' => $this->students(),
            'groups' => $this->groups(),
            'accounts' => $this->accounts(),
        ];
    }
}
