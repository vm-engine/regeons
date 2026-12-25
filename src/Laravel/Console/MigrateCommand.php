<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use VmEngine\Regeons\Database\Importer;

class MigrateCommand extends Command
{
    protected $signature = 'regeons:migrate {countries?* : ISO codes; default every enabled one} {--database= : Connection name}';

    protected $description = 'Load enabled countries into the database';

    public function handle(): int
    {
        $connection = DB::connection(is_string($name = $this->option('database')) ? $name : null);
        (new Importer($connection->getPdo(), $connection->getTablePrefix()))
            ->import(array_values((array) $this->argument('countries')));
        $this->info('Migrated.');

        return self::SUCCESS;
    }
}
