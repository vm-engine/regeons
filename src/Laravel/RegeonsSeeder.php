<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Laravel;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use VmEngine\Regeons\Database\Importer;

/** Loads every enabled country on the default connection. Re-runnable. */
class RegeonsSeeder extends Seeder
{
    public function run(): void
    {
        $connection = DB::connection();
        (new Importer($connection->getPdo(), $connection->getTablePrefix()))->import();
    }
}
