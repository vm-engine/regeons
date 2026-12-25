# vm-engine/regeons

Countries and their administrative regions as JSON files. Plain PHP, with optional Laravel and Livewire support.

| Country | Levels | Postal codes | Source |
| --- | --- | --- | --- |
| `ID` Indonesia | province, regency, district, village | none | [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah) (MIT), Kepmendagri 2025 |
| `US` United States | state, county, city | ZIP areas per county | US Census Bureau, 2020 code files |
| 226 others | region, district (38 have only region) | about 110 countries, partial for some | [GeoNames](https://www.geonames.org) (CC BY 4.0) |

US notes: the list includes territories; a city in two counties appears under both; ZIP areas are Census ZCTAs, which only approximate USPS ZIP codes; changes since 2020 are missing (Connecticut shows its old counties).

GeoNames notes: quality varies by country; level names are the generic "region" and "district"; there is no city level. Postal codes are only placed where GeoNames gives them a region, so some countries have few or none (for example South Africa). For Canada, the Netherlands and the United Kingdom only the first part of each code is included.

**Attribution:** data for those countries comes from GeoNames under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). If you use it, credit GeoNames, for example with a link to www.geonames.org.

## Install

The package is not on Packagist, so add its repository first. It is private: use a `git` entry to clone with your own HTTPS login.

```bash
composer config repositories.regeons git https://github.com/vm-engine/regeons.git
```

```bash
composer require vm-engine/regeons:^0.2
```

## Data folder

US and ID are enabled out of the box. Each country is compressed in `resources/bundles/`, and adding one extracts it to JSON. Bundles stay in the package, so a removed country can be added back.

The first `add` or `remove` copies the data to `regeons-data/` in your project root (`REGEONS_DATA_PATH` overrides it). Commit that folder.

```bash
vendor/bin/regeons list
```

```bash
vendor/bin/regeons add US
```

```bash
vendor/bin/regeons remove ID
```

## Reading

```php
use VmEngine\Regeons\Regeons;

Regeons::countries();                                    // ['AF' => 'Afghanistan', …] every ISO country
Regeons::enabled();                                      // ['ID', 'US']

$us = Regeons::country('US');
$us->levels();                                           // ['state', 'county', 'city']
$us->children();                                         // [['code' => '01', 'name' => 'Alabama'], …]
$us->children('06');                                     // counties of California
$us->find('06.037.44000');                               // ['code' => '06.037.44000', 'name' => 'Los Angeles']
$us->postalCodes('06.037');                              // ['90001', …]
```

## Database

Creates and fills `region_countries`, `regions` and `region_postal_codes` in SQLite, MySQL/MariaDB or PostgreSQL. Safe to run again: ids never change. Removing a country does not delete its rows.

```bash
REGEONS_DB_PASSWORD=secret vendor/bin/regeons migrate --dsn="mysql:host=127.0.0.1;dbname=app" --user=app
```

## Laravel

The service provider is auto-discovered and registers the migration. Then either run the command or call the seeder from your `DatabaseSeeder`:

```bash
php artisan migrate
```

```bash
php artisan regeons:migrate
```

```php
$this->call(\VmEngine\Regeons\Laravel\RegeonsSeeder::class);
```

Also `regeons:list`, `regeons:add US ID` and `regeons:remove ID`. Models are in `VmEngine\Regeons\Laravel\Models`: `Country`, `Region`, `PostalCode`.

## Livewire

`VmEngine\Regeons\Laravel\Livewire\WithRegionFields` gives a form cascading selects with as many levels as the chosen country has.

```php
use WithRegionFields;

public function mount(): void
{
    $this->initRegionFields($model->country_id, $model->region_id);
    // For rows saved as text, add names: ['country' => 'Indonesia', 'province' => 'Jawa Barat']
}

protected function regionCountryCodes(): array
{
    return []; // [] = every country; exactly one code preselects and locks it
}

public function save(): void
{
    $this->validate([...$rules, ...$this->regionRules()]);
    $model->fill([...$data, ...$this->regionAttributes()])->save(); // country_id, region_id
}
```

```blade
<select wire:model.live="countryId">…$this->regionCountryOptions…</select>
@foreach ($this->regionLevels as $level => $label)
    <select wire:model.live="regionIds.{{ $level }}" wire:key="region-{{ $level }}-{{ $regionIds[$level - 1] ?? $countryId }}">
        @foreach ($this->regionOptions($level) as $option)…@endforeach
    </select>
@endforeach
```

Also `regionHasData`, `regionPostalCodeOptions`, `regionNames()` and `regionDepth()` (override to store fewer levels).

## Development

```bash
vendor/bin/pest
```

`tools/build-us.php` rebuilds the US bundle from the Census downloads, and `tools/build-geonames.php` the other countries from GeoNames.
