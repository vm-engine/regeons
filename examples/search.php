<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;

require __DIR__.'/bootstrap.php';

// php examples/search.php <name> [<CC>]
foreach (Regeons::search($argv[1] ?? 'kabupaten bandung', $argv[2] ?? null, limit: 10) as $region) {
    echo "{$region['country']}  {$region['code']}  ", implode(' › ', $region['path']), "\n";
}
