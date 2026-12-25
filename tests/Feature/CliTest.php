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

it('searches by name through list', function () {
    regeons('add', 'ID', 'US');

    expect(regeons('list', '--search=cileunyi kulon')[1])->toBe("ID  32.04.05.2001  Jawa Barat › Kabupaten Bandung › Cileunyi › Cileunyi Kulon\n")
        ->and(regeons('list', 'US', '--search=cileunyi')[1])->toBe("No matches.\n");
});

/** A migrated SQLite database with ID and US; returns its DSN. */
function migrated(string $root): string
{
    $dsn = 'sqlite:'.$root.'/db.sqlite';
    regeons('add', 'ID', 'US');
    regeons('migrate', '--dsn='.$dsn);

    return $dsn;
}

function ask(array $arguments, ?Closure $confirm): string
{
    $out = fopen('php://memory', 'w+');
    Cli::run(['regeons', ...$arguments], $out, $confirm);
    rewind($out);

    return (string) stream_get_contents($out);
}

it('deletes a removed country from the database only when told to', function () {
    $dsn = migrated($this->root);
    $count = fn (string $table) => (int) column(new PDO($dsn), "SELECT COUNT(*) FROM {$table}")[0];
    $questions = [];
    $no = function (string $question) use (&$questions): bool {
        $questions[] = $question;

        return false;
    };

    expect(ask(['remove', 'US', '--dsn='.$dsn], null))->toContain('US: 3 regions stay in the database')
        ->and(ask(['remove', 'US', '--dsn='.$dsn], $no))->toContain('US: database left as it is.')
        ->and($questions)->toBe(['Also delete US from the database (3 regions)?'])
        ->and($count('regions'))->toBe(8)
        ->and(ask(['remove', 'US', '--dsn='.$dsn], fn () => true))->toContain('US: 3 regions deleted')
        ->and($count('regions'))->toBe(5)
        ->and($count('region_postal_codes'))->toBe(0)
        ->and(ask(['remove', 'ID', '--force', '--dsn='.$dsn], null))->toContain('ID: 5 regions deleted')
        ->and($count('regions'))->toBe(0)
        ->and($count('region_countries'))->toBe(3);
});

it('takes the database from REGEONS_DSN and says when there is nothing to delete from', function () {
    putenv('REGEONS_DSN='.migrated($this->root));
    try {
        expect(ask(['remove', 'US', '--force'], null))->toContain('US: 3 regions deleted');
    } finally {
        putenv('REGEONS_DSN');
    }

    expect(ask(['remove', 'ID', '--force'], null))->toContain('No database given')
        ->and(ask(['remove', 'ID', '--dsn=sqlite::memory:'], null))->toBe("ID removed.\n");
});

it('says when --force finds nothing to delete', function () {
    regeons('add', 'ID');

    expect(ask(['remove', 'ID', '--force', '--dsn=sqlite::memory:'], null))->toContain('ID: no regions in the database.');
});
