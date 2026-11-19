<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Illuminate\Foundation\Bus\PendingDispatch;
use Snairbef\Laradapo\Jobs\Sync\Groups;
use Snairbef\Laradapo\Jobs\Sync\Schools;
use Snairbef\Laradapo\Jobs\Sync\Staff;
use Snairbef\Laradapo\Jobs\Sync\Students;

final readonly class Dispatch
{
    public function __construct(
        private string $queue = 'default',
    ) {}

    public function schools(): PendingDispatch
    {
        return Schools::dispatch()->onQueue($this->queue);
    }

    public function staff(): PendingDispatch
    {
        return Staff::dispatch()->onQueue($this->queue);
    }

    public function groups(): PendingDispatch
    {
        return Groups::dispatch()->onQueue($this->queue);
    }

    public function students(): PendingDispatch
    {
        return Students::dispatch()->onQueue($this->queue);
    }

    public function all(): void
    {
        $this->schools();
        $this->staff();
        $this->groups();
        $this->students();
    }
}
