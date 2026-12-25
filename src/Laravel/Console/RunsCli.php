<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel\Console;

use VmEngine\Regeons\Cli;

/** Runs the same code as bin/regeons and relays its output. */
trait RunsCli
{
    private function cli(string ...$arguments): int
    {
        $output = fopen('php://memory', 'w+') ?: throw new \RuntimeException('Cannot buffer output.');
        $status = Cli::run(['regeons', ...array_values($arguments)], $output);
        rewind($output);
        foreach (explode("\n", rtrim((string) stream_get_contents($output))) as $line) {
            $status === self::SUCCESS ? $this->line($line) : $this->error($line);
        }

        return $status;
    }
}
