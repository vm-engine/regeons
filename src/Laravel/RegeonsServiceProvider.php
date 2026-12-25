<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel;

use Illuminate\Support\ServiceProvider;
use VmEngine\Regeons\Regeons;

class RegeonsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/regeons.php', 'regeons');
    }

    public function boot(): void
    {
        if (is_string($path = config('regeons.path'))) {
            Regeons::use($path);
        }

        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../../config/regeons.php' => config_path('regeons.php')], 'regeons-config');
            $this->commands([
                Console\ListCommand::class,
                Console\AddCommand::class,
                Console\RemoveCommand::class,
                Console\MigrateCommand::class,
            ]);
        }
    }
}
