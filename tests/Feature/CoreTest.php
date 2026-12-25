<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;

beforeEach(fn () => $this->root = fixtureRegeons());

it('lists every country and which have data available', function () {
    expect(Regeons::countries())->toBe(['FR' => 'France', 'ID' => 'Indonesia', 'US' => 'United States'])
        ->and(Regeons::available())->toBe(['ID', 'US'])
        ->and(Regeons::enabled())->toBe([]);
});

it('extracts a bundle when a country is added and reads it', function () {
    Regeons::add('id');
    Regeons::add('US');

    $id = Regeons::country('ID');
    expect(Regeons::enabled())->toBe(['ID', 'US'])
        ->and($id->levels())->toBe(['province', 'regency', 'district', 'village'])
        ->and($id->children())->toBe([['code' => '11', 'name' => 'Aceh'], ['code' => '32', 'name' => 'Jawa Barat']])
        ->and($id->children('32.04.05'))->toBe([['code' => '32.04.05.2001', 'name' => 'Cileunyi Kulon']])
        ->and($id->find('32.04'))->toBe(['code' => '32.04', 'name' => 'Kabupaten Bandung'])
        ->and($id->find('99.01'))->toBeNull()
        ->and(Regeons::country('US')->postalCodes('06.037'))->toBe(['90001', '90002']);
});

it('removes a country and can add it back from the compressed bundle', function () {
    Regeons::add('US');
    Regeons::remove('US');
    expect(Regeons::enabled())->toBe([]);

    Regeons::add('US');
    expect(Regeons::country('US')->children('06'))->toHaveCount(1);
});

it('starts a project data folder from the default data, so defaults survive the first change', function () {
    Regeons::add('US');
    Regeons::use($this->root.'/project', $this->root.'/resources', $this->root.'/data');
    expect(Regeons::enabled())->toBe(['US']);

    Regeons::add('ID');

    expect(Regeons::enabled())->toBe(['ID', 'US'])->and(is_dir($this->root.'/project/US'))->toBeTrue();
});

it('rejects codes that are not countries or have no data', function (string $code) {
    Regeons::add($code);
})->with(['FR', '../x', 'ZZ'])->throws(InvalidArgumentException::class);

it('refuses to read a country that is not enabled', function () {
    Regeons::country('US');
})->throws(InvalidArgumentException::class);

it('does not read files outside the country folder', function () {
    Regeons::add('US');

    expect(Regeons::country('US')->find('../../resources/levels'))->toBeNull();
});

it('keeps the default countries when a custom data folder is configured', function () {
    Regeons::use($this->root.'/custom');

    expect(Regeons::enabled())->toBe(['ID', 'US']);
});

it('reports tidy folder paths', function () {
    Regeons::use(null);

    expect(Regeons::projectPath())->not->toContain('..')->not->toContain('//')
        ->and(Regeons::dataPath())->not->toContain('..');
});

it('points to the list command instead of printing every country', function () {
    expect(fn () => Regeons::add('FR'))->toThrow(InvalidArgumentException::class, 'No regional data for FR. See: regeons list');
});
