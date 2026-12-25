<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use VmEngine\Regeons\Cli;
use VmEngine\Regeons\Database\Importer;

class RemoveCommand extends Command
{
    use RunsCli;

    protected $signature = 'regeons:remove {countries* : ISO codes} {--database= : Connection name} {--force : Also delete from the database without asking}';

    protected $description = 'Remove countries from the data folder and, if confirmed, the database';

    public function handle(): int
    {
        $codes = array_values((array) $this->argument('countries'));
        // An empty --dsn stops the shared code using REGEONS_DSN: the app's connection is used below.
        $status = $this->cli('remove', '--dsn=', ...$codes);
        if ($status !== self::SUCCESS) {
            return $status;
        }

        $force = (bool) $this->option('force');
        $confirm = $this->input->isInteractive() ? fn (string $question): bool => $this->confirm($question) : null;
        try {
            $connection = DB::connection(is_string($name = $this->option('database')) ? $name : null);
            $database = new Importer($connection->getPdo(), $connection->getTablePrefix());
            foreach ($codes as $code) {
                if (($message = Cli::purge($database, (string) $code, $force, $confirm)) !== null) {
                    $this->line($message);
                }
            }
        } catch (Throwable $exception) {
            // An app without a reachable database can still remove files.
            $this->warn('Database not changed: '.$exception->getMessage());

            return $force ? self::FAILURE : self::SUCCESS;
        }

        return self::SUCCESS;
    }
}
