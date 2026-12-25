<?php

/**
 * Builds a bundle for every country except ID and US (which have deeper sources) from GeoNames
 * files (CC BY 4.0, credit https://www.geonames.org).
 *
 *   php tools/build-geonames.php <dir holding the three files> [resources dir]
 *
 * https://download.geonames.org/export/dump/{admin1CodesASCII,admin2Codes}.txt
 * https://download.geonames.org/export/zip/allCountries.zip (unpacked: allCountries.txt)
 */

declare(strict_types=1);

$source = $argv[1] ?? exit("Usage: php tools/build-geonames.php <source dir> [resources dir]\n");
$resources = $argv[2] ?? __DIR__.'/../resources';
const KEEP = ['ID', 'US'];
setlocale(LC_CTYPE, 'C.UTF-8'); // without it, iconv turns "é" into "?"

/** @return Generator<int, list<string>> */
function rows(string $file, string $delimiter = "\t"): Generator
{
    $handle = fopen($file, 'r') ?: exit("Cannot read {$file}\n");
    while (($line = fgets($handle)) !== false) {
        yield explode($delimiter, rtrim($line, "\r\n"));
    }
}

$known = [];
foreach (rows($resources.'/countries.csv', ',') as $row) {
    $known[$row[0]] = true;
}
unset($known['code']);
foreach (KEEP as $code) {
    unset($known[$code]);
}

/** The same place is spelled "Békés" in one file and "Bekes County" in another. */
function fold(string $name): string
{
    $plain = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
    // Some iconv builds write accents as marks: "Békés" → "B'ek'es".
    $plain = strtolower($plain === false || $plain === '' ? $name : str_replace(["'", '`', '^', '"', '~'], '', $plain));

    return trim((string) preg_replace('/^(provincia de |province of |regierungsbezirk )| (county|district|province|region)$/', '', $plain));
}

/** @var array<string, array<string, string>> $regions country => region code => name */
$regions = [];
/** @var array<string, array<string, string>> $byName country => "parent|folded name" => region code */
$byName = [];
/** @var array<string, array<string, array<string, string>>> $districts country => folded name or "#leaf code" => codes */
$districts = [];
foreach (['admin1CodesASCII.txt', 'admin2Codes.txt'] as $file) {
    foreach (rows("{$source}/{$file}") as [$key, $name, $ascii]) {
        [$country, $code] = explode('.', $key, 2);
        $dot = strrpos($code, '.');
        $parent = $dot === false ? '' : substr($code, 0, $dot);
        // Codes become file names, so only plain dotted ones are taken from the download.
        if (preg_match('/^[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)?$/', $code) !== 1 || $code === 'index') {
            continue;
        }
        if (! isset($known[$country]) || $name === '' || ($parent !== '' && ! isset($regions[$country][$parent]))) {
            continue;
        }
        $regions[$country][$code] = $name;
        foreach ([fold($name), fold($ascii)] as $spelling) {
            $byName[$country][$parent.'|'.$spelling] = $code;
            if ($dot !== false) {
                $districts[$country][$spelling][$code] = $code;
            }
        }
        if ($dot !== false) {
            $districts[$country]['#'.substr($code, $dot + 1)][$code] = $code;
        }
    }
}

/**
 * The region under $parent that a postal row names. GeoNames' postal codes often use local names
 * ("Bayern" for Bavaria), so fall back to the admin code.
 */
$match = function (string $country, string $parent, string $name, string $adminCode) use (&$regions, &$byName): ?string {
    $found = $name === '' ? null : ($byName[$country][$parent.'|'.fold($name)] ?? null);
    if ($found !== null) {
        return $found;
    }
    $code = $parent === '' ? $adminCode : "{$parent}.{$adminCode}";

    return $adminCode !== '' && isset($regions[$country][$code]) ? $code : null;
};

/** The one district in the country with this name, or else this code. */
$district = function (string $country, string $name, string $adminCode) use (&$districts): ?string {
    foreach ([$name === '' ? '' : fold($name), $adminCode === '' ? '' : '#'.$adminCode] as $key) {
        if (count($districts[$country][$key] ?? []) === 1) {
            return array_first($districts[$country][$key]);
        }
    }

    return null;
};

/** @var array<string, array<string, true>> $postal "@region code" => postal code => true, for one country */
$postal = [];
$stats = [];
$written = [];

$write = function (string $country) use (&$regions, &$postal, &$written, $resources): void {
    $out = gzopen("{$resources}/bundles/{$country}.csv.gz", 'w9') ?: exit("Cannot write {$country}\n");
    $line = fn (string $code, string $name) => gzwrite($out, $code.',"'.str_replace('"', '""', $name)."\"\n");
    gzwrite($out, "code,name\n");
    foreach ($regions[$country] as $code => $name) {
        $line((string) $code, $name);
    }
    foreach ($postal as $region => $codes) {
        foreach ($codes as $code => $true) {
            $line($region, (string) $code);
        }
    }
    gzclose($out);
    $written[$country] = true;
};

/** @param  array<string, array<string|int, true>>  $areas  "name1\tcode1\tname2\tcode2" => postal codes */
$place = function (string $country, array $areas) use (&$postal, &$stats, $match, $district, $write): void {
    $postal = $found = $learned = [];
    foreach (array_keys($areas) as $area) {
        [$name1, $code1, $name2, $code2] = explode("\t", $area);
        $state = $match($country, '', $name1, $code1);
        $region = $state === null
            ? $district($country, $name2, $code2)
            : ($match($country, $state, $name2, $code2) ?? $state);
        if ($region !== null) {
            $found[$area] = $region;
            // Remember which state the postal file's code means, for rows that only name the state.
            $code1 === '' || $learned[$code1] = explode('.', $region)[0];
        }
    }
    foreach ($areas as $area => $zips) {
        $region = $found[$area] ?? $learned[explode("\t", $area)[1]] ?? null;
        $stats[$country] ??= [0, 0];
        $stats[$country][0] += count($zips);
        if ($region !== null) {
            $stats[$country][1] += count($zips);
            $postal['@'.$region] = ($postal['@'.$region] ?? []) + $zips;
        }
    }
    $write($country);
};

$current = null;
$areas = [];
foreach (rows("{$source}/allCountries.txt") as $row) {
    [$country, $zip, , $name1, $code1, $name2, $code2] = array_pad($row, 7, '');
    if (! isset($regions[$country])) {
        continue;
    }
    if ($country !== $current) {
        $current === null || $place($current, $areas);
        isset($written[$country]) && exit("allCountries.txt is not grouped by country ({$country})\n");
        [$current, $areas] = [$country, []];
    }
    $areas["{$name1}\t{$code1}\t{$name2}\t{$code2}"][$zip] = true;
}
$current === null || $place($current, $areas);

$postal = [];
foreach (array_keys(array_diff_key($regions, $written)) as $country) {
    $write($country);
}

$levels = json_decode((string) file_get_contents($resources.'/levels.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($regions as $country => $list) {
    $deep = array_any(array_keys($list), fn (int|string $code): bool => str_contains((string) $code, '.'));
    $levels[$country] = $deep ? ['region', 'district'] : ['region'];
}
ksort($levels);
file_put_contents($resources.'/levels.json', json_encode($levels, JSON_THROW_ON_ERROR)."\n");

printf("%d countries, %d of them with two levels\n", count($regions), count(array_filter($levels, fn (array $l): bool => count($l) === 2)));
foreach ($stats as $country => [$total, $matched]) {
    printf("%s postal codes %d, placed %d%%\n", $country, $total, $total === 0 ? 0 : intdiv($matched * 100, $total));
}
