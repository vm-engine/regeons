<?php

declare(strict_types=1);

use VmEngine\Regeons\Regeons;

// Works from a clone of the package and from vendor/vm-engine/regeons.
require is_file($autoload = __DIR__.'/../vendor/autoload.php') ? $autoload : __DIR__.'/../../../autoload.php';

// The examples use a throwaway data folder, so running one never changes your project.
$work = sys_get_temp_dir().'/regeons-example-'.bin2hex(random_bytes(6));
mkdir($work);
Regeons::use($work.'/data');

register_shutdown_function(function () use ($work): void {
    foreach (glob($work.'/data/*', GLOB_ONLYDIR) ?: [] as $country) {
        Regeons::delete($country);
    }
    @rmdir($work.'/data');
    array_map(unlink(...), glob($work.'/*') ?: []);
    rmdir($work);
});

return $work;
