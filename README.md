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
composer require vm-engine/regeons:^1.0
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

## Commands

`list` shows every country with data (228 lines, shortened here):

```text
$ vendor/bin/regeons list
AD  Andorra  -
AE  United Arab Emirates  -
…
ID  Indonesia  enabled
…
US  United States  enabled
…
Data folder: /path/to/project/regeons-data
```

With `--search`, `list` finds regions by name in the enabled countries. Name countries to narrow it: `list US --search="los angeles"`.

```text
$ vendor/bin/regeons list --search="kabupaten bandung"
ID  32.04  Jawa Barat › Kabupaten Bandung
ID  32.17  Jawa Barat › Kabupaten Bandung Barat
```

`remove` deletes the country's files. Given a database (`--dsn=` or `REGEONS_DSN`, plus `--user=` and `--prefix=` if needed) that holds the country, it also asks about deleting it there:

```text
$ vendor/bin/regeons remove MY --dsn=sqlite:db.sqlite
MY removed.
Also delete MY from the database (160 regions)? [y/N] y
MY: 160 regions deleted from the database.
```

`--force` deletes without asking. With no terminal to ask (CI, scripts) and no `--force`, the rows stay.

Deleting removes the country's regions and postal codes; the country stays in `region_countries`. It **cannot be undone for saved references**: your foreign keys decide what happens to rows pointing at those regions, and adding the country again gives new ids.

## Reading

```php
use VmEngine\Regeons\Regeons;

$us = Regeons::country('US');
$us->children('06');                 // counties of California
```

### `Regeons`

Every method is static.

| Call | Example output |
| --- | --- |
| `countries()` every ISO country | `['AF' => 'Afghanistan', 'AL' => 'Albania', …]` (250) |
| `available()` countries with data | `['AD', 'AE', 'AF', 'AG', …]` (228) |
| `enabled()` | `['ID', 'US']` |
| `levels('ID')` | `['province', 'regency', 'district', 'village']` |
| `country('US')` | a `Country`; throws `InvalidArgumentException` if not enabled |
| `search('kabupaten bandung', 'ID', limit: 20)` | see below |
| `add('MY')` | extracts the country into the data folder; returns nothing |
| `remove('MY')` | removes its files (not database rows); returns nothing |
| `projectPath()` where `add` and `remove` write | `'/path/to/project/regeons-data'` |
| `dataPath()` where data is read | the project path, or `…/vendor/vm-engine/regeons/data` before the first change |
| `resourcePath()` bundles and country list | `'…/vendor/vm-engine/regeons/src/../resources'` |
| `use($path)` override the data folder | returns nothing; `use(null)` restores the default |

`search()` ignores case, matches part of a name and lists exact matches first. Without a country code it searches every enabled one.

```php
Regeons::search('kabupaten bandung', 'ID');
// [
//     ['country' => 'ID', 'code' => '32.04', 'name' => 'Kabupaten Bandung',
//      'path' => ['Jawa Barat', 'Kabupaten Bandung']],
//     ['country' => 'ID', 'code' => '32.17', 'name' => 'Kabupaten Bandung Barat',
//      'path' => ['Jawa Barat', 'Kabupaten Bandung Barat']],
// ]
```

### `Country`

`$us = Regeons::country('US');`

| Call | Example output |
| --- | --- |
| `$us->code`, `$us->name` | `'US'`, `'United States'` |
| `$us->levels()` | `['state', 'county', 'city']` |
| `$us->children()` top level | `[['code' => '01', 'name' => 'Alabama'], ['code' => '02', 'name' => 'Alaska'], …]` |
| `$us->children('06')` | `[['code' => '06.001', 'name' => 'Alameda County'], ['code' => '06.003', 'name' => 'Alpine County'], …]` |
| `$us->find('06.037.44000')` | `['code' => '06.037.44000', 'name' => 'Los Angeles']` |
| `$us->find('99')` | `null` |
| `$us->postalCodes('06.037')` | `['90001', '90002', '90003', …]` (304) |
| `$us->tree()` | yields each top region with everything under it: `['code' => '01', 'name' => 'Alabama', 'children' => [...]]` |

### Examples

Runnable scripts in [`examples/`](examples). They use a temporary data folder, so your data is never changed.

```bash
php examples/reading.php
```

```bash
php examples/search.php "kabupaten bandung" ID
```

```bash
php examples/countries.php
```

```bash
php examples/database.php
```

## Database

Creates and fills `region_countries`, `regions` and `region_postal_codes` in SQLite, MySQL/MariaDB or PostgreSQL. Safe to run again: ids never change. Rows are only deleted through `remove` (see Commands).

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

Also `regeons:list` (with `--search=`), `regeons:add US ID` and `regeons:remove ID`. `regeons:remove` asks before deleting from the default connection (or `--database=`); `--force` skips the question. Models are in `VmEngine\Regeons\Laravel\Models`: `Country`, `Region`, `PostalCode`.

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
