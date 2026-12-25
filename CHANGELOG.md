# Changelog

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
