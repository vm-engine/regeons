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
        regeons add <CC>...                extract a country into the data folder
        regeons remove <CC>...             remove a country (add it back any time)
        regeons migrate [<CC>...] --dsn=<PDO DSN> [--user=<name>] [--prefix=<table prefix>]
                                           load into a database; password from REGEONS_DB_PASSWORD

        TXT;

    /**
     * @param  list<string>  $argv
     * @param  resource  $output
     */
    public static function run(array $argv, $output): int
    {
        $arguments = $options = [];
        foreach (array_slice($argv, 1) as $argument) {
            if (preg_match('/^--(dsn|user|prefix)=(.*)$/', $argument, $matches) === 1) {
                $options[$matches[1]] = $matches[2];
            } else {
                $arguments[] = $argument;
            }
        }
        $command = array_shift($arguments);

        try {
            if ($command === 'list') {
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
                }
            } elseif ($command === 'migrate') {
                $dsn = $options['dsn'] ?? throw new InvalidArgumentException('migrate needs --dsn=, e.g. --dsn=sqlite:regions.sqlite');
                $pdo = new PDO($dsn, $options['user'] ?? null, getenv('REGEONS_DB_PASSWORD') ?: null);
                (new Importer($pdo, $options['prefix'] ?? ''))->import($arguments);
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
}
