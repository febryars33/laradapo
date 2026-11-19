<?php

declare(strict_types=1);

namespace Snairbef\Laradapo\Tests;

use Illuminate\Database\Eloquent\Factories\Factory;
use Orchestra\Testbench\TestCase as Orchestra;
use Snairbef\Laradapo\LaradapoServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'Snairbef\\Laradapo\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );
    }

    protected function getPackageProviders($app): array
    {
        return [
            LaradapoServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $migrations = [
            __DIR__.'/../database/migrations/create_dapodik_schools_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_staff_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_accounts_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_rooms_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_groups_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_courses_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_lessons_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_members_table.php.stub',
            __DIR__.'/../database/migrations/create_dapodik_students_table.php.stub',
        ];

        foreach ($migrations as $path) {
            $migration = include $path;
            $migration->up();
        }
    }
}
