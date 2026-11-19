<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Commands;

use Illuminate\Console\Command;
use Snairbef\Laradapo\Laradapo;

final class Sync extends Command
{
    protected $signature = 'laradapo:sync
                            {target=all : Target resource (all, schools, staff, groups, students)}
                            {--queue : Dispatch sync jobs to the configured queue}';

    protected $description = 'Synchronize Dapodik Web Services data into the local database';

    public function handle(Laradapo $dapodik): int
    {
        $target = strtolower((string) $this->argument('target'));

        $targets = match ($target) {
            'all' => ['schools', 'staff', 'groups', 'students'],
            'schools', 'staff', 'groups', 'students' => [$target],
            default => null,
        };

        if ($targets === null) {
            $this->components->error("Unknown target [{$target}]. Allowed: all, schools, staff, groups, students.");

            return self::FAILURE;
        }

        $queued = (bool) $this->option('queue');

        foreach ($targets as $item) {
            if ($queued) {
                $dapodik->dispatch()->{$item}();
                $this->components->info("Dispatched [{$item}] sync job to queue.");

                continue;
            }

            $count = $dapodik->sync()->{$item}();
            $this->components->info("Synchronized [{$item}]: {$count} record(s).");
        }

        return self::SUCCESS;
    }
}
