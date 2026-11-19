<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Commands;

use Illuminate\Console\Command;

class LaradapoCommand extends Command
{
    public $signature = 'laradapo';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
