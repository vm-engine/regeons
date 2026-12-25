# Changelog

## [Unreleased]

### Changed
- README: install straight from Packagist with `composer require vm-engine/regeons`; no repository entry needed.

## [1.0.0] - 2026-12-25

First stable release. No breaking changes to the PHP API since 0.2.1; `remove` can now ask to delete database rows.

### Added
- `Regeons::search()`, and `list --search=<name>` (also on `regeons:list`).
- `remove` can delete the country from the database: it asks first, `--force` skips the question. The database is `--dsn`/`REGEONS_DSN`, or the Laravel connection.
- `Importer::count()` and `Importer::delete()`.
- Example scripts in `examples/`.
- README reference for `Regeons` and `Country`, with example output.

## [0.2.1] - 2026-12-25

### Fixed
- Folder paths in `regeons list` no longer contain `..` or `//`.
- Adding a country without data points to `regeons list` instead of printing every code.

### Added
- Install steps in the README.

## [0.2.0] - 2026-12-25

### Added
- `initRegionFields()` takes saved place names, so addresses stored as text are preselected.

## [0.1.0] - 2026-12-25

### Added
- Countries and their regions as JSON files, usable without Laravel, with `regeons add`/`remove` to enable countries from compressed bundles.
- Indonesia (province to village) and the United States (state, county, city, ZIP codes), enabled by default.
- Bundles for 226 more countries from GeoNames (CC BY 4.0): regions, districts and postal codes where available.
- `regeons` bin command and a database importer for SQLite, MySQL/MariaDB and PostgreSQL.
- Laravel support: service provider, migration, models, seeder and `regeons:*` commands.
- `WithRegionFields` Livewire trait for cascading region selects.
