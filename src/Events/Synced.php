<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class Synced
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly string $resource,
        public readonly int $count,
    ) {}
}
