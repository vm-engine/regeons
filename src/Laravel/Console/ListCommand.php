<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Console;

use Illuminate\Console\Command;

class ListCommand extends Command
{
    use RunsCli;

    protected $signature = 'regeons:list {countries?* : ISO codes to search in} {--search= : Find regions by name}';

    protected $description = 'List countries with regional data, and which are enabled';

    public function handle(): int
    {
        $search = $this->option('search');

        return is_string($search)
            ? $this->cli('list', '--search='.$search, ...array_values((array) $this->argument('countries')))
            : $this->cli('list');
    }
}
