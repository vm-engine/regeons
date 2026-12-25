<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;
use VmEngine\Regeons\Tests\TestCase;

uses(TestCase::class)->in('Feature/Laravel');

/** A small resources dir (countries, levels, ID + US bundles) and an empty project data dir. */
function fixtureRegeons(): string
{
    $root = sys_get_temp_dir().'/regeons-'.bin2hex(random_bytes(6));
    mkdir($root.'/resources/bundles', 0777, true);
    file_put_contents($root.'/resources/countries.csv', "code,name\nFR,France\nID,Indonesia\nUS,\"United States\"\n");
    file_put_contents($root.'/resources/levels.json', '{"ID":["province","regency","district","village"],"US":["state","county","city"]}');
    file_put_contents($root.'/resources/bundles/ID.csv.gz', gzencode(
        "code,name\n32,Jawa Barat\n32.04,Kabupaten Bandung\n32.04.05,Cileunyi\n32.04.05.2001,Cileunyi Kulon\n11,Aceh\n99.01,Orphan\n"
    ));
    file_put_contents($root.'/resources/bundles/US.csv.gz', gzencode(
        "code,name\n06,California\n06.037,\"Los Angeles County\"\n06.037.44000,\"Los Angeles\"\n@06.037,90001\n@06.037,90002\n"
    ));
    Regeons::use($root.'/data', $root.'/resources', $root.'/no-defaults');

    return $root;
}

function sqlite(): PDO
{
    return new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

/** @return list<mixed> */
function column(PDO $pdo, string $sql): array
{
    return $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
}
