<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Tests;

use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;
use VmEngine\Regeons\Laravel\RegeonsServiceProvider;

abstract class TestCase extends Testbench
{
    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, RegeonsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    }
}
