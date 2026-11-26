<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Snairbef\Laradapo\LaradapoServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->runPackageMigrationsOnce();
    }

    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LaradapoServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('dapodik.host', 'http://dapodik.local:5774');
        $app['config']->set('dapodik.token', 'test-token');
        $app['config']->set('dapodik.npsn', '20219780');
        $app['config']->set('dapodik.timeout', 30);
        $app['config']->set('dapodik.prefix', 'dapodik_');
        $app['config']->set('dapodik.queue', 'dapodik');
    }

    private function runPackageMigrationsOnce(): void
    {
        if (Schema::hasTable('dapodik_groups')) {
            return;
        }

        $migrations = [
            __DIR__.'/../database/migrations/create_dapodik_schools_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_staff_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_accounts_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_rooms_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_groups_tables.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_students_table.php.stub',
        ];

        foreach ($migrations as $path) {
            if (! file_exists($path)) {
                continue;
            }

            $migration = include $path;

            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }
        }
    }
}
