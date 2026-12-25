<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Console;

use Illuminate\Console\Command;

class RemoveCommand extends Command
{
    use RunsCli;

    protected $signature = 'regeons:remove {countries* : ISO codes}';

    protected $description = 'Remove countries from the data folder';

    public function handle(): int
    {
        return $this->cli('remove', ...array_values((array) $this->argument('countries')));
    }
}
