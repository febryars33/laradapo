<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Snairbef\Laradapo\Jobs\SyncEntityJob;

final readonly class Dispatch
{
    /**
     * Target queue name override.
     */
    private ?string $queue;

    /**
     * Create a new Dispatch helper instance.
     */
    public function __construct(?string $queue = null)
    {
        $this->queue = $queue;
    }

    /**
     * Specify queue name for dispatched sync jobs.
     */
    public function on(string $queue): self
    {
        return new self($queue);
    }

    /**
     * Resolve target queue name.
     */
    public function queue(): string
    {
        if ($this->queue !== null && trim($this->queue) !== '') {
            return $this->queue;
        }

        /** @var string $configured */
        $configured = config('dapodik.queue', 'default');

        return $configured;
    }

    /**
     * Dispatch school sync job.
     */
    public function school(): void
    {
        $this->dispatchEntity('school');
    }

    /**
     * Dispatch rooms sync job.
     */
    public function rooms(): void
    {
        $this->dispatchEntity('rooms');
    }

    /**
     * Dispatch staff sync job.
     */
    public function staff(): void
    {
        $this->dispatchEntity('staff');
    }

    /**
     * Dispatch students sync job.
     */
    public function students(): void
    {
        $this->dispatchEntity('students');
    }

    /**
     * Dispatch groups sync job.
     */
    public function groups(): void
    {
        $this->dispatchEntity('groups');
    }

    /**
     * Dispatch accounts sync job.
     */
    public function accounts(): void
    {
        $this->dispatchEntity('accounts');
    }

    /**
     * Dispatch all sync jobs in strict Master -> Child order.
     */
    public function all(): void
    {
        foreach (['school', 'rooms', 'staff', 'students', 'groups', 'accounts'] as $entity) {
            $this->dispatchEntity($entity);
        }
    }

    /**
     * Dispatch a single entity sync job onto the configured queue.
     */
    private function dispatchEntity(string $entity): void
    {
        SyncEntityJob::dispatch($entity)->onQueue($this->queue());
    }
}
