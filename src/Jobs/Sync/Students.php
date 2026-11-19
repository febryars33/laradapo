<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Jobs\Sync;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Snairbef\Laradapo\Actions\Sync\Students as SyncStudentsAction;
use Snairbef\Laradapo\Contracts\Transport;

final class Students implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public function handle(Transport $transport): void
    {
        (new SyncStudentsAction($transport))->execute();
    }
}
