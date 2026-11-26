<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Facades;

use Illuminate\Support\Facades\Facade;
use Snairbef\Laradapo\Dispatch;
use Snairbef\Laradapo\Resources\Accounts;
use Snairbef\Laradapo\Resources\Groups;
use Snairbef\Laradapo\Resources\Rooms;
use Snairbef\Laradapo\Resources\Schools;
use Snairbef\Laradapo\Resources\Staff;
use Snairbef\Laradapo\Resources\Students;
use Snairbef\Laradapo\Sync;

/**
 * Facade entry point for the Laradapo Dapodik synchronization SDK.
 *
 * @method static Schools schools()
 * @method static Rooms rooms()
 * @method static Staff staff()
 * @method static Students students()
 * @method static Groups groups()
 * @method static Accounts accounts()
 * @method static Sync sync()
 * @method static Dispatch dispatch()
 *
 * @see \Snairbef\Laradapo\Laradapo
 */
final class Laradapo extends Facade
{
    /**
     * Get the registered container binding name for the facade.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'laradapo';
    }
}
