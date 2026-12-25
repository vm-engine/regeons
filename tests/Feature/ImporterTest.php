<?php

declare(strict_types=1);

use VmEngine\Regeons\Database\Importer;
use VmEngine\Regeons\Regeons;

beforeEach(function () {
    fixtureRegeons();
    Regeons::add('ID');
    Regeons::add('US');
});

it('creates the tables and loads every enabled country', function () {
    $pdo = sqlite();

    (new Importer($pdo))->import();

    expect(column($pdo, 'SELECT code FROM region_countries ORDER BY code'))->toBe(['FR', 'ID', 'US'])
        ->and(column($pdo, 'SELECT code FROM regions ORDER BY code'))->toHaveCount(8)
        ->and(column($pdo, "SELECT p.code FROM regions c JOIN regions p ON p.id = c.parent_id WHERE c.code = '32.04.05.2001'"))->toBe(['32.04.05'])
        ->and(column($pdo, "SELECT level FROM regions WHERE code = '06.037.44000'"))->toEqual([3])
        ->and(column($pdo, 'SELECT code FROM region_postal_codes ORDER BY code'))->toBe(['90001', '90002']);
});

it('is safe to run again and updates names without changing ids', function () {
    $pdo = sqlite();
    $importer = new Importer($pdo);
    $importer->import();
    $pdo->exec("UPDATE regions SET name = 'Old' WHERE code = '32'");
    $id = column($pdo, "SELECT id FROM regions WHERE code = '32'");

    $importer->import();

    expect(column($pdo, "SELECT name FROM regions WHERE code = '32'"))->toBe(['Jawa Barat'])
        ->and(column($pdo, "SELECT id FROM regions WHERE code = '32'"))->toBe($id)
        ->and(column($pdo, 'SELECT id FROM regions'))->toHaveCount(8)
        ->and(column($pdo, 'SELECT id FROM region_postal_codes'))->toHaveCount(2);
});

it('can load one country into prefixed tables', function () {
    $pdo = sqlite();

    (new Importer($pdo, 'app_'))->import(['us']);

    expect(column($pdo, 'SELECT code FROM app_regions'))->toHaveCount(3);
});

it('rolls back and closes its transaction when a load fails', function () {
    $pdo = sqlite();

    expect(fn () => (new Importer($pdo))->import(['ID', 'FR']))->toThrow(InvalidArgumentException::class)
        ->and($pdo->inTransaction())->toBeFalse()
        ->and(column($pdo, 'SELECT code FROM regions'))->toBe([]);
});
