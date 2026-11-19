<?php

declare(strict_types=1);

namespace Snairbef\Laradapo;

use Illuminate\Http\Client\Factory;
use Snairbef\Laradapo\Commands\Sync;
use Snairbef\Laradapo\Contracts\Transport;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class LaradapoServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laradapo')
            ->hasConfigFile('dapodik')
            ->hasCommand(Sync::class)
            ->hasMigrations([
                'create_dapodik_schools_table',
                'create_dapodik_staff_table',
                'create_dapodik_accounts_table',
                'create_dapodik_rooms_table',
                'create_dapodik_groups_table',
                'create_dapodik_courses_table',
                'create_dapodik_lessons_table',
                'create_dapodik_members_table',
                'create_dapodik_students_table',
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(Transport::class, function ($app): Client {
            /** @var array{host?: string, token?: string, npsn?: string, timeout?: int} $config */
            $config = $app['config']->get('laradapo', []);

            return new Client(
                http: $app->make(Factory::class),
                host: (string) ($config['host'] ?? ''),
                token: (string) ($config['token'] ?? ''),
                npsn: (string) ($config['npsn'] ?? ''),
                timeout: (int) ($config['timeout'] ?? 30),
            );
        });

        // Daftarkan ke kelas utama Laradapo::class
        $this->app->singleton(Laradapo::class, function ($app): Laradapo {
            $queue = (string) $app['config']->get('laradapo.queue', 'default');

            return new Laradapo(
                transport: $app->make(Transport::class),
                queue: $queue,
            );
        });
    }
}
