<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Console;

use Illuminate\Console\Command;

class AddCommand extends Command
{
    use RunsCli;

    protected $signature = 'regeons:add {countries* : ISO codes, e.g. US ID}';

    protected $description = 'Enable countries in the data folder';

    public function handle(): int
    {
        return $this->cli('add', ...array_values((array) $this->argument('countries')));
    }
}
