<?php

/**
 * Builds resources/bundles/US.csv.gz from US Census Bureau files (public domain).
 *
 *   php tools/build-us.php <dir holding the four downloads>
 *
 * https://www2.census.gov/geo/docs/reference/codes2020/{national_state2020,national_county2020,national_place_by_county2020}.txt
 * https://www2.census.gov/geo/docs/maps-data/data/rel2020/zcta520/tab20_zcta520_county20_natl.txt
 */

declare(strict_types=1);

$source = $argv[1] ?? exit("Usage: php tools/build-us.php <source dir>\n");

/** @return Generator<int, array<string, string>> rows of a pipe-delimited Census file, keyed by header */
$read = function (string $file) use ($source): Generator {
    $lines = fopen("{$source}/{$file}", 'r') ?: exit("Cannot read {$file}\n");
    $header = explode('|', trim((string) fgets($lines), "\u{FEFF}\r\n"));
    while (($line = fgets($lines)) !== false) {
        yield array_combine($header, explode('|', rtrim($line, "\r\n")));
    }
};

$states = $counties = $places = $zips = [];

foreach ($read('national_state2020.txt') as $row) {
    $states[$row['STATEFP']] = $row['STATE_NAME'];
}
foreach ($read('national_county2020.txt') as $row) {
    $counties["{$row['STATEFP']}.{$row['COUNTYFP']}"] = $row['COUNTYNAME'];
}
foreach ($read('national_place_by_county2020.txt') as $row) {
    // "Autaugaville town" → "Autaugaville". Lowercase suffixes only, so "Carson City" stays.
    $name = preg_replace('/( (city and borough|city|town|village|borough|municipality|comunidad|zona urbana|urban county|(unified|metro|metropolitan|consolidated) government|CDP))?( \(balance\))?$/', '', $row['PLACENAME']);
    $places["{$row['STATEFP']}.{$row['COUNTYFP']}.{$row['PLACEFP']}"] = $name;
}
foreach ($read('tab20_zcta520_county20_natl.txt') as $row) {
    if ($row['GEOID_ZCTA5_20'] !== '') {
        $county = substr($row['GEOID_COUNTY_20'], 0, 2).'.'.substr($row['GEOID_COUNTY_20'], 2);
        if (isset($counties[$county])) {
            $zips[] = ['@'.$county, $row['GEOID_ZCTA5_20']];
        }
    }
}

$out = gzopen(__DIR__.'/../resources/bundles/US.csv.gz', 'w9') ?: exit("Cannot write the bundle\n");
$write = fn (string $code, string $name) => gzwrite($out, $code.',"'.str_replace('"', '""', $name)."\"\n");
gzwrite($out, "code,name\n");
foreach ([$states, $counties, $places] as $level) {
    ksort($level, SORT_STRING);
    foreach ($level as $code => $name) {
        $write((string) $code, $name);
    }
}
foreach ($zips as [$code, $zip]) {
    $write($code, $zip);
}
gzclose($out);

printf("%d states, %d counties, %d places, %d county ZIP rows\n", count($states), count($counties), count($places), count($zips));
