<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Console;

use Illuminate\Console\Command;

class ListCommand extends Command
{
    use RunsCli;

    protected $signature = 'regeons:list';

    protected $description = 'List countries with regional data, and which are enabled';

    public function handle(): int
    {
        return $this->cli('list');
    }
}
