<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Snairbef\Laradapo\Contracts\Transport;
use Snairbef\Laradapo\Resources\Accounts;
use Snairbef\Laradapo\Resources\Groups;
use Snairbef\Laradapo\Resources\Rooms;
use Snairbef\Laradapo\Resources\Schools;
use Snairbef\Laradapo\Resources\Staff;
use Snairbef\Laradapo\Resources\Students;

final readonly class Laradapo
{
    /**
     * HTTP transport contract.
     */
    private Transport $transport;

    /**
     * Create a new Laradapo SDK entry point.
     */
    public function __construct(Transport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Access the school resource fetcher.
     */
    public function schools(): Schools
    {
        return new Schools($this->transport);
    }

    /**
     * Access the rooms resource fetcher.
     */
    public function rooms(): Rooms
    {
        return new Rooms($this->transport);
    }

    /**
     * Access the GTK staff resource fetcher.
     */
    public function staff(): Staff
    {
        return new Staff($this->transport);
    }

    /**
     * Access the students resource fetcher.
     */
    public function students(): Students
    {
        return new Students($this->transport);
    }

    /**
     * Access the study groups resource fetcher.
     */
    public function groups(): Groups
    {
        return new Groups($this->transport);
    }

    /**
     * Access the Dapodik accounts resource fetcher.
     */
    public function accounts(): Accounts
    {
        return new Accounts($this->transport);
    }

    /**
     * Access synchronous sync runner.
     */
    public function sync(): Sync
    {
        return new Sync($this->transport);
    }

    /**
     * Access queue dispatcher.
     */
    public function dispatch(): Dispatch
    {
        return new Dispatch;
    }
}
