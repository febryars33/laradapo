<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Jobs\Sync;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Snairbef\Laradapo\Actions\Sync\Groups as SyncGroupsAction;
use Snairbef\Laradapo\Contracts\Transport;

final class Groups implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 180;

    public function handle(Transport $transport): void
    {
        (new SyncGroupsAction($transport))->execute();
    }
}
