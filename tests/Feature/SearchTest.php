<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;

beforeEach(function () {
    $this->root = fixtureRegeons();
    Regeons::add('ID');
    Regeons::add('US');
});

it('searches enabled countries by part of a name, ignoring case', function () {
    expect(Regeons::search('BANDUNG'))->toBe([
        ['country' => 'ID', 'code' => '32.04', 'name' => 'Kabupaten Bandung', 'path' => ['Jawa Barat', 'Kabupaten Bandung']],
    ]);
});

it('lists exact matches first and honours the limit and country', function () {
    expect(array_column(Regeons::search('los angeles'), 'code'))->toBe(['06.037.44000', '06.037'])
        ->and(Regeons::search('los angeles', limit: 1))->toHaveCount(1)
        ->and(Regeons::search('los angeles', 'id'))->toBe([])
        ->and(Regeons::search('  '))->toBe([]);
});

it('refuses to search a country that is not enabled', function () {
    expect(fn () => Regeons::search('x', 'FR'))->toThrow(InvalidArgumentException::class);
});
