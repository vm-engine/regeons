<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use VmEngine\Regeons\Laravel\Models\Country;
use VmEngine\Regeons\Laravel\Models\Region;
use VmEngine\Regeons\Laravel\RegeonsSeeder;
use VmEngine\Regeons\Regeons;

uses(RefreshDatabase::class);

beforeEach(fn () => fixtureRegeons());

it('creates the tables through its migration', function () {
    expect(Schema::hasTable('region_countries'))->toBeTrue()
        ->and(Schema::hasTable('regions'))->toBeTrue()
        ->and(Schema::hasTable('region_postal_codes'))->toBeTrue();
});

it('seeds the enabled countries and exposes them as models', function () {
    Regeons::add('US');

    $this->seed(RegeonsSeeder::class);

    $state = Country::query()->where('code', 'US')->sole()->regions()->whereNull('parent_id')->sole();
    $county = $state->children()->sole();
    expect($state->name)->toBe('California')
        ->and($county->parent->is($state))->toBeTrue()
        ->and($county->postalCodes()->orderBy('code')->pluck('code')->all())->toBe(['90001', '90002'])
        ->and(Region::query()->count())->toBe(3);
});

it('manages countries with artisan commands', function () {
    $this->artisan('regeons:add', ['countries' => ['US', 'ID']])->assertSuccessful();
    $this->artisan('regeons:list')->expectsOutputToContain('Indonesia')->assertSuccessful();
    $this->artisan('regeons:remove', ['countries' => ['ID']])->assertSuccessful();
    $this->artisan('regeons:migrate')->assertSuccessful();

    expect(Regeons::enabled())->toBe(['US'])->and(Region::query()->count())->toBe(3);
});

it('fails the command for a country without data', function () {
    $this->artisan('regeons:add', ['countries' => ['FR']])->assertFailed();
});

it('asks before removing a country from the database', function () {
    Regeons::add('US');
    $this->artisan('regeons:migrate')->assertSuccessful();

    $this->artisan('regeons:remove', ['countries' => ['US']])
        ->expectsConfirmation('Also delete US from the database (3 regions)?', 'no')
        ->assertSuccessful();
    expect(Region::query()->count())->toBe(3);

    $this->artisan('regeons:remove', ['countries' => ['US'], '--no-interaction' => true])->assertSuccessful();
    expect(Region::query()->count())->toBe(3);

    $this->artisan('regeons:remove', ['countries' => ['US'], '--force' => true])
        ->expectsOutputToContain('US: 3 regions deleted')
        ->assertSuccessful();
    expect(Region::query()->count())->toBe(0);
});

it('searches through the list command', function () {
    Regeons::add('US');

    $this->artisan('regeons:list', ['--search' => 'los angeles county'])
        ->expectsOutputToContain('California › Los Angeles County')
        ->assertSuccessful();
});
