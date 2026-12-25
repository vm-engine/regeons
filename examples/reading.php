<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;

require __DIR__.'/bootstrap.php';

echo count(Regeons::countries()), ' countries, ', count(Regeons::available()), " with data\n";
echo 'Enabled: ', implode(', ', Regeons::enabled()), "\n\n";

$us = Regeons::country('US');
echo "{$us->name} (", implode(' > ', $us->levels()), ")\n";
foreach (array_slice($us->children('06'), 0, 20) as $county) {
    echo "  {$county['code']}  {$county['name']}\n";
}
echo 'Los Angeles County ZIP areas: ', implode(', ', array_slice($us->postalCodes('06.037'), 0, 5)), ", …\n";
