<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Snairbef\Laradapo\Commands\Sync;
use Snairbef\Laradapo\Contracts\Transport;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class LaradapoServiceProvider extends PackageServiceProvider
{
    /**
     * Configure package details, config file, commands, and migrations.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laradapo')
            ->hasConfigFile('laradapo')
            ->hasCommand(Sync::class)
            ->hasMigrations([
                'create_dapodik_schools_table',
                'create_dapodik_staff_table',
                'create_dapodik_accounts_table',
                'create_dapodik_rooms_table',
                'create_dapodik_groups_tables',
                'create_dapodik_students_table',
            ]);
    }

    /**
     * Register package bindings into the service container.
     */
    public function packageRegistered(): void
    {
        /**
         * Transport client singleton binding.
         */
        $this->app->singleton(Transport::class, static function (Application $app): Client {
            /** @var array{host?: string, token?: string, npsn?: string, timeout?: int} $config */
            $config = $app['config']->get('dapodik');

            if (! is_array($config) || $config === []) {
                /** @var array{host?: string, token?: string, npsn?: string, timeout?: int} $config */
                $config = $app['config']->get('laradapo', []);
            }

            return new Client(
                http: $app->make(Factory::class),
                host: (string) ($config['host'] ?? ''),
                token: (string) ($config['token'] ?? ''),
                npsn: (string) ($config['npsn'] ?? ''),
                timeout: (int) ($config['timeout'] ?? 30),
            );
        });

        /**
         * Core Laradapo SDK instance singleton binding.
         */
        $this->app->singleton(Laradapo::class, static function (Application $app): Laradapo {
            return new Laradapo(
                transport: $app->make(Transport::class),
            );
        });

        /**
         * String container alias used by the Laradapo facade accessor.
         */
        $this->app->alias(Laradapo::class, 'laradapo');
    }
}
