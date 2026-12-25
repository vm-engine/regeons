<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;

it('builds bundles from GeoNames files, leaving countries with better sources alone', function () {
    $root = fixtureRegeons();
    $source = $root.'/geonames';
    mkdir($source);
    file_put_contents($root.'/resources/countries.csv', "code,name\nDE,Germany\nID,Indonesia\nSG,Singapore\n");
    file_put_contents($source.'/admin1CodesASCII.txt', "DE.02\tBavaria\tBavaria\t1\nDE.16\tBerlin\tBerlin\t2\nID.30\tWest Java\tWest Java\t3\nZZ.01\tNowhere\tNowhere\t4\nDE.a/b\tEvil\tEvil\t7\n");
    file_put_contents($source.'/admin2Codes.txt', "DE.02.091\tUpper Bavaria\tUpper Bavaria\t5\nDE.02.092\tLower Bavaria\tLower Bavaria\t6\n");
    $zip = fn (string ...$cells): string => implode("\t", array_pad($cells, 12, ''))."\n";
    file_put_contents($source.'/allCountries.txt',
        $zip('DE', '80331', 'München', 'Bayern', '02', 'Upper Bavaria', '091')      // admin1 by code, admin2 by name
        .$zip('DE', '80331', 'München', 'Bayern', '02', 'Upper Bavaria', '091')     // repeated place
        .$zip('DE', '84028', 'Landshut', 'Bayern', '02', 'Niederbayern', '092')     // both by code
        .$zip('DE', '10115', 'Berlin', 'Berlin', '')                                // admin1 by name
        .$zip('DE', '99999', 'Lost', 'Unknown', '77')                               // no region: dropped
    );

    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../../tools/build-geonames.php').' '
        .escapeshellarg($source).' '.escapeshellarg($root.'/resources'), $output, $status);
    expect($status)->toBe(0, implode("\n", $output));

    Regeons::add('DE');
    $germany = Regeons::country('DE');
    expect(Regeons::available())->toBe(['DE', 'ID', 'US'])   // ID and US are the fixture bundles, untouched
        ->and($germany->levels())->toBe(['region', 'district'])
        ->and($germany->children())->toBe([['code' => '02', 'name' => 'Bavaria'], ['code' => '16', 'name' => 'Berlin']])
        ->and($germany->children('02'))->toHaveCount(2)
        ->and($germany->postalCodes('02.091'))->toBe(['80331'])
        ->and($germany->postalCodes('02.092'))->toBe(['84028'])
        ->and($germany->postalCodes('16'))->toBe(['10115'])
        ->and(Regeons::levels('ID'))->toBe(['province', 'regency', 'district', 'village']);
});

it('places postal codes through the district when the state is named differently', function () {
    $root = fixtureRegeons();
    $source = $root.'/geonames';
    mkdir($source);
    file_put_contents($root.'/resources/countries.csv', "code,name\nES,Spain\nHU,Hungary\n");
    file_put_contents($source.'/admin1CodesASCII.txt', "ES.51\tAndalusia\tAndalusia\t1\nHU.03\tBekes County\tBekes County\t2\n");
    file_put_contents($source.'/admin2Codes.txt', "ES.51.SE\tProvincia de Sevilla\tProvincia de Sevilla\t3\n");
    $zip = fn (string ...$cells): string => implode("\t", array_pad($cells, 12, ''))."\n";
    file_put_contents($source.'/allCountries.txt',
        $zip('ES', '41001', 'Sevilla', 'Andalucia', 'AN', 'Sevilla', 'SE')   // district by its code
        .$zip('ES', '41900', 'Camas', 'Andalucia', 'AN')                     // state learned from the row above
        .$zip('HU', '5600', 'Békéscsaba', 'Békés', 'BE')                     // accents and "County" ignored
    );

    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../../tools/build-geonames.php').' '
        .escapeshellarg($source).' '.escapeshellarg($root.'/resources'), $output, $status);
    expect($status)->toBe(0, implode("\n", $output));

    Regeons::add('ES');
    Regeons::add('HU');
    expect(Regeons::country('ES')->postalCodes('51.SE'))->toBe(['41001'])
        ->and(Regeons::country('ES')->postalCodes('51'))->toBe(['41900'])
        ->and(Regeons::country('HU')->postalCodes('03'))->toBe(['5600']);
});
