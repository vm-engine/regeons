<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use VmEngine\Regeons\Laravel\Livewire\WithRegionFields;
use VmEngine\Regeons\Laravel\Models\Country;
use VmEngine\Regeons\Laravel\Models\Region;
use VmEngine\Regeons\Laravel\RegeonsSeeder;
use VmEngine\Regeons\Regeons;

uses(RefreshDatabase::class);

class RegionForm extends Component
{
    use WithRegionFields;

    public static array $codes = [];

    public static ?int $depth = null;

    public array $saved = [];

    public function mount(?int $regionId = null, array $names = []): void
    {
        $this->initRegionFields(regionId: $regionId, names: $names);
    }

    protected function regionCountryCodes(): array
    {
        return self::$codes;
    }

    protected function regionDepth(): ?int
    {
        return self::$depth;
    }

    public function save(): void
    {
        $this->validate($this->regionRules());
        $this->saved = [...$this->regionAttributes(), 'names' => $this->regionNames()];
    }

    public function render(): string
    {
        return '<div></div>';
    }
}

function regionId(string $code): string
{
    return (string) Region::query()->where('code', $code)->value('id');
}

beforeEach(function () {
    fixtureRegeons();
    Regeons::add('ID');
    Regeons::add('US');
    $this->seed(RegeonsSeeder::class);
    RegionForm::$codes = [];
    RegionForm::$depth = null;
    $this->us = (string) Country::query()->where('code', 'US')->value('id');
});

it('cascades options and level names by country', function () {
    $form = Livewire::test(RegionForm::class)->set('countryId', $this->us);

    expect($form->instance()->regionLevels)->toBe([1 => 'state', 2 => 'county', 3 => 'city'])
        ->and($form->instance()->regionOptions(1))->toBe([['value' => regionId('06'), 'label' => 'California']])
        ->and($form->instance()->regionOptions(2))->toBe([]);

    $form->set('regionIds.1', regionId('06'))->set('regionIds.2', regionId('06.037'));

    expect($form->instance()->regionOptions(3))->toHaveCount(1)
        ->and($form->instance()->regionPostalCodeOptions)->toBe(['90001', '90002']);
});

it('clears lower levels only when a level really changes', function () {
    $form = Livewire::test(RegionForm::class)->set('countryId', $this->us)
        ->set('regionIds.1', regionId('06'))->set('regionIds.2', regionId('06.037'));

    $form->set('regionIds.1', regionId('06'))->assertSet('regionIds.2', regionId('06.037'));
    $form->set('regionIds.1', null)->assertSet('regionIds.2', null);
    $form->set('regionIds.1', regionId('06'))->set('countryId', null)->assertSet('regionIds', []);
});

it('fills the whole chain from the saved region and reports attributes', function () {
    Livewire::test(RegionForm::class, ['regionId' => (int) regionId('06.037.44000')])
        ->assertSet('countryId', $this->us)
        ->assertSet('regionIds.2', regionId('06.037'))
        ->call('save')
        ->assertSet('saved.region_id', (int) regionId('06.037.44000'))
        ->assertSet('saved.names.city', 'Los Angeles');
});

it('stops at the depth the form stores and locks a single country', function () {
    RegionForm::$codes = ['US'];
    RegionForm::$depth = 1;

    $form = Livewire::test(RegionForm::class)->assertSet('countryId', $this->us);

    expect($form->instance()->regionLevels)->toBe([1 => 'state'])
        ->and($form->instance()->regionCountryLocked)->toBeTrue()
        ->and($form->instance()->regionCountryOptions)->toHaveCount(1);
});

it('rejects a region that is not under the one above it', function () {
    Livewire::test(RegionForm::class)->set('countryId', $this->us)
        ->set('regionIds.1', regionId('06'))
        ->set('regionIds.2', regionId('32.04'))
        ->call('save')
        ->assertHasErrors('regionIds.2');
});

it('never saves a region id from a level it did not validate', function () {
    Livewire::test(RegionForm::class)->set('countryId', $this->us)
        ->set('regionIds.1', regionId('06'))
        ->set('regionIds.9', regionId('32.04'))
        ->call('save')
        ->assertSet('saved.region_id', (int) regionId('06'));
});

it('matches a saved address by names, for rows written before the selects existed', function () {
    $form = Livewire::test(RegionForm::class, ['names' => ['country' => 'indonesia', 'province' => 'jawa barat', 'regency' => 'Nowhere']]);

    $form->assertSet('countryId', (string) Country::query()->where('code', 'ID')->value('id'))
        ->assertSet('regionIds', [1 => regionId('32')]);
});

it('matches the country by its code and ignores names when another country is locked', function () {
    Livewire::test(RegionForm::class, ['names' => ['country' => 'us', 'state' => 'California']])
        ->assertSet('regionIds.1', regionId('06'));

    RegionForm::$codes = ['ID'];
    Livewire::test(RegionForm::class, ['names' => ['country' => 'United States', 'province' => 'Jawa Barat']])
        ->assertSet('regionIds', []);
});
