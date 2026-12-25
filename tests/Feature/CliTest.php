<?php

declare(strict_types=1);

use VmEngine\Regeons\Cli;
use VmEngine\Regeons\Regeons;

beforeEach(fn () => $this->root = fixtureRegeons());

/** @return array{int, string} */
function regeons(string ...$arguments): array
{
    $out = fopen('php://memory', 'w+');
    $status = Cli::run(['regeons', ...$arguments], $out);
    rewind($out);

    return [$status, (string) stream_get_contents($out)];
}

it('adds, lists and removes countries', function () {
    expect(regeons('add', 'US', 'ID')[0])->toBe(0)
        ->and(regeons('list')[1])->toContain('ID  Indonesia', 'enabled')
        ->and(regeons('remove', 'US')[0])->toBe(0)
        ->and(Regeons::enabled())->toBe(['ID']);
});

it('migrates into a database given by DSN', function () {
    regeons('add', 'ID');
    $file = $this->root.'/db.sqlite';

    expect(regeons('migrate', '--dsn=sqlite:'.$file)[0])->toBe(0)
        ->and(column(new PDO('sqlite:'.$file), 'SELECT code FROM regions'))->toHaveCount(5);
});

it('reports errors and usage with a failing status', function () {
    expect(regeons('add', 'FR'))->sequence(
        fn ($status) => $status->toBe(1),
        fn ($output) => $output->toContain('No regional data for FR'),
    )->and(regeons('migrate')[0])->toBe(1)->and(regeons()[0])->toBe(1);
});
