<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;

require __DIR__.'/bootstrap.php';

Regeons::add('MY');
echo 'MY added. Enabled: ', implode(', ', Regeons::enabled()), "\n";
echo 'First regions: ', implode(', ', array_slice(array_column(Regeons::country('MY')->children(), 'name'), 0, 5)), "\n";

Regeons::remove('MY');
echo 'MY removed. Enabled: ', implode(', ', Regeons::enabled()), "\n";
