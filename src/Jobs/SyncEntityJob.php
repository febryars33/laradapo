<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use InvalidArgumentException;
use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Sync;

final class SyncEntityJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Entity identifier to synchronize.
     */
    public string $entity;

    /**
     * Create a new queued sync job.
     */
    public function __construct(string $entity)
    {
        $this->entity = $entity;
    }

    /**
     * Execute the queued sync job.
     */
    public function handle(Transport $transport): void
    {
        $sync = new Sync($transport);

        match ($this->entity) {
            'school' => $sync->school(),
            'rooms' => $sync->rooms(),
            'staff' => $sync->staff(),
            'students' => $sync->students(),
            'groups' => $sync->groups(),
            'accounts' => $sync->accounts(),
            default => throw new InvalidArgumentException("Unsupported sync entity [{$this->entity}]."),
        };
    }
}
