<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Illuminate\Support\Collection;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Data\Group;
use Snairbef\Laradapo\Data\Staff;
use Snairbef\Laradapo\Resources\Groups;
use Snairbef\Laradapo\Resources\Schools;

final readonly class Laradapo
{
    public function __construct(
        private Transport $transport,
        private string $queue = 'default',
    ) {}

    public function schools(): Schools
    {
        return new Schools($this->transport);
    }

    /**
     * @return Collection<int, Staff>
     */
    public function staff(): Collection
    {
        return (new Resources\Staff($this->transport))->get();
    }

    /**
 * @return \Illuminate\Support\Collection<int, \Snairbef\Laradapo\Data\Student>
 */
public function students(): \Illuminate\Support\Collection
{
    return (new \Snairbef\Laradapo\Resources\Students($this->transport))->get();
}

    /**
     * @return Collection<int, Group>
     */
    public function groups(): Collection
    {
        return (new Groups($this->transport))->get();
    }

    public function sync(): Sync
    {
        return new Sync($this->transport);
    }

    public function dispatch(): Dispatch
    {
        return new Dispatch((string) config('dapodik.queue', 'default'));
    }
}
