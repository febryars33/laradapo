<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Commands;

use Illuminate\Console\Command;
use Snairbef\Laradapo\Laradapo;
use Throwable;

final class Sync extends Command
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'laradapo:sync
                            {target=all : Target entity (all, school, rooms, staff, students, groups, accounts)}
                            {--queue= : Dispatch sync jobs to queue (optional queue name)}
                            {--sync-queue : Dispatch jobs using default configured queue}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize Dapodik Web Services data into the local database';

    /**
     * Execute the console command.
     */
    public function handle(Laradapo $dapodik): int
    {
        $rawTarget = strtolower(trim((string) $this->argument('target')));

        $normalizedTarget = match ($rawTarget) {
            'schools' => 'school',
            default => $rawTarget,
        };

        $allowed = ['all', 'school', 'rooms', 'staff', 'students', 'groups', 'accounts'];

        if (! in_array($normalizedTarget, $allowed, true)) {
            $this->components->error(
                "Unknown target [{$rawTarget}]. Allowed: all, school, rooms, staff, students, groups, accounts."
            );

            return self::FAILURE;
        }

        $targets = $normalizedTarget === 'all'
            ? ['school', 'rooms', 'staff', 'students', 'groups', 'accounts']
            : [$normalizedTarget];

        $queueOption = $this->option('queue');
        $useQueue = is_string($queueOption) || (bool) $this->option('sync-queue');
        $queueName = is_string($queueOption) && trim($queueOption) !== ''
            ? trim($queueOption)
            : (string) config('dapodik.queue', 'default');

        $startedAt = microtime(true);
        $rows = [];

        $this->newLine();
        $this->components->info(
            $useQueue
                ? "Dispatching Dapodik sync [{$normalizedTarget}] to queue [{$queueName}]..."
                : "Running Dapodik sync [{$normalizedTarget}] in Master -> Child sequence..."
        );

        foreach ($targets as $item) {
            $itemStart = microtime(true);

            try {
                if ($useQueue) {
                    $dispatcher = $dapodik->dispatch()->on($queueName);

                    match ($item) {
                        'school' => $dispatcher->school(),
                        'rooms' => $dispatcher->rooms(),
                        'staff' => $dispatcher->staff(),
                        'students' => $dispatcher->students(),
                        'groups' => $dispatcher->groups(),
                        'accounts' => $dispatcher->accounts(),
                    };

                    $elapsed = number_format((microtime(true) - $itemStart) * 1000, 0).' ms';
                    $rows[] = [$item, 'QUEUED', '-', $elapsed];
                    $this->components->twoColumnDetail("Target [{$item}]", "<fg=yellow>QUEUED ({$queueName})</>");

                    continue;
                }

                $count = match ($item) {
                    'school' => $dapodik->sync()->school(),
                    'rooms' => $dapodik->sync()->rooms(),
                    'staff' => $dapodik->sync()->staff(),
                    'students' => $dapodik->sync()->students(),
                    'groups' => $dapodik->sync()->groups(),
                    'accounts' => $dapodik->sync()->accounts(),
                };

                $elapsed = number_format((microtime(true) - $itemStart) * 1000, 0).' ms';
                $rows[] = [$item, 'SYNCED', (string) $count, $elapsed];
                $this->components->twoColumnDetail("Target [{$item}]", "<fg=green>{$count} record(s)</> <fg=gray>({$elapsed})</>");
            } catch (Throwable $exception) {
                $elapsed = number_format((microtime(true) - $itemStart) * 1000, 0).' ms';
                $rows[] = [$item, 'FAILED', '0', $elapsed];

                $this->newLine();
                $this->components->error("Failed syncing [{$item}]: {$exception->getMessage()}");
                $this->table(['Entity', 'Status', 'Records', 'Duration'], $rows);

                return self::FAILURE;
            }
        }

        $totalElapsed = number_format((microtime(true) - $startedAt), 2).'s';

        $this->newLine();
        $this->table(['Entity', 'Status', 'Records', 'Duration'], $rows);
        $this->components->info("Completed in {$totalElapsed}.");
        $this->newLine();

        return self::SUCCESS;
    }
}
