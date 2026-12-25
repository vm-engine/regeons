<?php

declare(strict_types=1);

namespace VmEngine\Regeons;

use InvalidArgumentException;
use PDO;
use Throwable;
use VmEngine\Regeons\Database\Importer;

/** The `regeons` bin command. */
final class Cli
{
    private const USAGE = <<<'TXT'
        regeons list                       countries with data, and which are enabled
        regeons list [<CC>...] --search=<name>
                                           find regions by name in the enabled countries
        regeons add <CC>...                extract a country into the data folder
        regeons remove <CC>...             remove a country (add it back any time)
               [--dsn=<PDO DSN>] [--force] also delete it from that database (asks, unless --force)
        regeons migrate [<CC>...] --dsn=<PDO DSN> [--user=<name>] [--prefix=<table prefix>]
                                           load into a database; password from REGEONS_DB_PASSWORD
        --dsn defaults to REGEONS_DSN

        TXT;

    /**
     * @param  list<string>  $argv
     * @param  resource  $output
     * @param  (callable(string): bool)|null  $confirm  asks a yes/no question; null when nobody can answer
     */
    public static function run(array $argv, $output, ?callable $confirm = null): int
    {
        $arguments = $options = [];
        $force = false;
        foreach (array_slice($argv, 1) as $argument) {
            if (preg_match('/^--(dsn|user|prefix|search)=(.*)$/', $argument, $matches) === 1) {
                $options[$matches[1]] = $matches[2];
            } elseif ($argument === '--force') {
                $force = true;
            } else {
                $arguments[] = $argument;
            }
        }
        $command = array_shift($arguments);
        $dsn = $options['dsn'] ?? (getenv('REGEONS_DSN') ?: '');
        $database = fn (): Importer => new Importer(
            new PDO($dsn, $options['user'] ?? null, getenv('REGEONS_DB_PASSWORD') ?: null),
            $options['prefix'] ?? '',
        );

        try {
            if ($command === 'list' && isset($options['search'])) {
                $matches = [];
                foreach ($arguments ?: [null] as $code) {
                    $matches = [...$matches, ...Regeons::search($options['search'], $code)];
                }
                foreach ($matches as $match) {
                    fwrite($output, "{$match['country']}  {$match['code']}  ".implode(' › ', $match['path'])."\n");
                }
                if ($matches === []) {
                    fwrite($output, "No matches.\n");
                } elseif (count($matches) >= 20) {
                    fwrite($output, "Showing the first matches only; use a longer name to narrow it down.\n");
                }
            } elseif ($command === 'list') {
                $enabled = Regeons::enabled();
                $names = Regeons::countries();
                foreach (Regeons::available() as $code) {
                    fwrite($output, sprintf("%s  %s  %s\n", $code, $names[$code] ?? $code, in_array($code, $enabled, true) ? 'enabled' : '-'));
                }
                fwrite($output, 'Data folder: '.Regeons::dataPath()."\n");
            } elseif (($command === 'add' || $command === 'remove') && $arguments !== []) {
                foreach ($arguments as $code) {
                    $command === 'add' ? Regeons::add($code) : Regeons::remove($code);
                    fwrite($output, strtoupper($code).($command === 'add' ? " added.\n" : " removed.\n"));
                    if ($command === 'remove' && $dsn !== '' && ($message = self::purge($database(), $code, $force, $confirm)) !== null) {
                        fwrite($output, $message."\n");
                    }
                }
                if ($command === 'remove' && $force && $dsn === '') {
                    fwrite($output, "No database given (--dsn or REGEONS_DSN): only the files were removed.\n");
                }
            } elseif ($command === 'migrate') {
                if ($dsn === '') {
                    throw new InvalidArgumentException('migrate needs --dsn=, e.g. --dsn=sqlite:regions.sqlite');
                }
                $database()->import($arguments);
                fwrite($output, "Migrated.\n");
            } else {
                fwrite($output, self::USAGE);

                return 1;
            }
        } catch (Throwable $exception) {
            fwrite($output, $exception->getMessage()."\n");

            return 1;
        }

        return 0;
    }

    /**
     * Deletes a removed country's rows, if the user says so.
     *
     * @param  (callable(string): bool)|null  $confirm
     * @return string|null what happened; null when there was nothing to delete and nobody asked to
     */
    public static function purge(Importer $database, string $code, bool $force, ?callable $confirm): ?string
    {
        $code = strtoupper($code);
        $count = $database->count($code);
        if ($count === 0) {
            // Asked to delete: silence would read as done, e.g. after a mistyped database path.
            return $force ? "{$code}: no regions in the database." : null;
        }
        if (! $force && $confirm === null) {
            return "{$code}: {$count} regions stay in the database (use --force to delete them).";
        }
        if (! $force && ! $confirm("Also delete {$code} from the database ({$count} regions)?")) {
            return "{$code}: database left as it is.";
        }
        $database->delete($code);

        return "{$code}: {$count} regions deleted from the database.";
    }
}
