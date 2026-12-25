<?php

declare(strict_types=1);

namespace VmEngine\Regeons;

use Composer\InstalledVersions;
use InvalidArgumentException;
use RuntimeException;

/**
 * Countries and their regions, stored as JSON: `{data}/{CC}/index.json` lists the top level and
 * `{data}/{CC}/{code}.json` holds everything under one top-level region. A country is enabled when
 * its folder exists; its compressed bundle stays in the package, so it can be added back any time.
 */
final class Regeons
{
    private static ?string $path = null;

    private static ?string $resources = null;

    private static ?string $defaults = null;

    /** Override the project data folder (and, for tests, where bundles and default data are read). */
    public static function use(?string $path, ?string $resources = null, ?string $defaults = null): void
    {
        [self::$path, self::$resources, self::$defaults] = [$path, $resources, $defaults];
    }

    /** Where `add` and `remove` write: use(), REGEONS_DATA_PATH, else `regeons-data` in the project root. */
    public static function projectPath(): string
    {
        if (self::$path !== null || getenv('REGEONS_DATA_PATH')) {
            return self::$path ?? (string) getenv('REGEONS_DATA_PATH');
        }
        // Composer gives it as "vendor/composer/../../".
        $root = InstalledVersions::getRootPackage()['install_path'];

        return rtrim(realpath($root) ?: $root, '/').'/regeons-data';
    }

    /** Where data is read: the project folder once it exists, the package's default data before that. */
    public static function dataPath(): string
    {
        $project = self::projectPath();

        return is_dir($project) ? $project : (self::$defaults ?? dirname(__DIR__).'/data');
    }

    public static function resourcePath(): string
    {
        return self::$resources ?? __DIR__.'/../resources';
    }

    /** @return array<string, string> ISO 3166-1 alpha-2 code => English name */
    public static function countries(): array
    {
        $handle = fopen(self::resourcePath().'/countries.csv', 'r') ?: throw new RuntimeException('countries.csv is missing.');
        fgetcsv($handle, escape: ''); // header
        $countries = [];
        while (($row = fgetcsv($handle, escape: '')) !== false) {
            $countries[(string) $row[0]] = (string) ($row[1] ?? '');
        }
        fclose($handle);

        return $countries;
    }

    /** @return list<string> level names top-down, e.g. state, county, city */
    public static function levels(string $code): array
    {
        return self::json(self::resourcePath().'/levels.json')[strtoupper($code)] ?? [];
    }

    /** @return list<string> countries with a bundle */
    public static function available(): array
    {
        return self::sorted(array_map(
            fn (string $file): string => basename($file, '.csv.gz'),
            glob(self::resourcePath().'/bundles/*.csv.gz') ?: [],
        ));
    }

    /** @return list<string> */
    public static function enabled(): array
    {
        return self::sorted(array_map(
            basename(...),
            glob(self::dataPath().'/[A-Z][A-Z]', GLOB_ONLYDIR) ?: [],
        ));
    }

    public static function country(string $code): Country
    {
        $code = strtoupper($code);
        if (! in_array($code, self::enabled(), true)) {
            throw new InvalidArgumentException("{$code} is not enabled. Add it with: regeons add {$code}");
        }

        return new Country($code, self::countries()[$code] ?? $code, self::dataPath().'/'.$code);
    }

    /** Extracts the country's bundle into the project data folder. */
    public static function add(string $code): void
    {
        $code = self::known($code);
        self::initProject();
        Extractor::extract(self::resourcePath()."/bundles/{$code}.csv.gz", self::projectPath().'/'.$code);
    }

    public static function remove(string $code): void
    {
        $code = self::known($code);
        self::initProject();
        self::delete(self::projectPath().'/'.$code);
    }

    public static function json(string $file): mixed
    {
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function delete(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }
        array_map(unlink(...), glob($directory.'/*.json') ?: []);
        rmdir($directory);
    }

    /** Validates the code before it is used in a path. */
    private static function known(string $code): string
    {
        $code = strtoupper($code);
        if (! in_array($code, self::available(), true)) {
            throw new InvalidArgumentException("No regional data for {$code}. See: regeons list");
        }

        return $code;
    }

    /** First change in a project: start from the default data, which lives in vendor/ and is wiped by updates. */
    private static function initProject(): void
    {
        $project = self::projectPath();
        if (is_dir($project)) {
            return;
        }
        $defaults = self::dataPath();
        if (! mkdir($project, 0775, true) && ! is_dir($project)) {
            throw new RuntimeException("Cannot create {$project}.");
        }
        foreach (glob($defaults.'/[A-Z][A-Z]', GLOB_ONLYDIR) ?: [] as $country) {
            mkdir($project.'/'.basename($country));
            foreach (glob($country.'/*.json') ?: [] as $file) {
                copy($file, $project.'/'.basename($country).'/'.basename($file));
            }
        }
    }

    /** @param  array<string>  $values
     * @return list<string> */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }
}
