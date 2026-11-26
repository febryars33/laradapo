<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Console;

use Illuminate\Console\Command;
use Snairbef\Laradapo\Laradapo;

final class SyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'laradapo:sync
        {entity=all : Target entity (all|school|rooms|staff|students|groups|accounts)}
        {--queue : Dispatch jobs to queue instead of running synchronously}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize Dapodik data in Master -> Child order';

    /**
     * Execute the console command.
     */
    public function handle(Laradapo $laradapo): int
    {
        $entity = (string) $this->argument('entity');
        $useQueue = (bool) $this->option('queue');

        if ($useQueue) {
            $dispatcher = $laradapo->dispatch();

            match ($entity) {
                'all' => $dispatcher->all(),
                'school' => $dispatcher->school(),
                'rooms' => $dispatcher->rooms(),
                'staff' => $dispatcher->staff(),
                'students' => $dispatcher->students(),
                'groups' => $dispatcher->groups(),
                'accounts' => $dispatcher->accounts(),
                default => null,
            };

            if (! in_array($entity, ['all', 'school', 'rooms', 'staff', 'students', 'groups', 'accounts'], true)) {
                $this->error("Unsupported entity [{$entity}].");

                return self::FAILURE;
            }

            $this->info("Dispatched [{$entity}] sync job(s) to queue.");

            return self::SUCCESS;
        }

        $runner = $laradapo->sync();

        $result = match ($entity) {
            'all' => $runner->all(),
            'school' => ['school' => $runner->school()],
            'rooms' => ['rooms' => $runner->rooms()],
            'staff' => ['staff' => $runner->staff()],
            'students' => ['students' => $runner->students()],
            'groups' => ['groups' => $runner->groups()],
            'accounts' => ['accounts' => $runner->accounts()],
            default => null,
        };

        if ($result === null) {
            $this->error("Unsupported entity [{$entity}].");

            return self::FAILURE;
        }

        foreach ($result as $key => $count) {
            $this->line("{$key}: {$count} record(s) synced.");
        }

        return self::SUCCESS;
    }
}
