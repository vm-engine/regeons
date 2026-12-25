<?php

declare(strict_types=1);

use VmEngine\Regeons\Database\Importer;

$work = require __DIR__.'/bootstrap.php';

$pdo = new PDO("sqlite:{$work}/regions.sqlite");
$database = new Importer($pdo);
$database->import(['US']);
echo $database->count('US'), " US regions in the database\n";

$query = $pdo->prepare('SELECT name FROM regions WHERE level = 1 ORDER BY code LIMIT 5');
$query->execute();
echo 'First states: ', implode(', ', $query->fetchAll(PDO::FETCH_COLUMN)), "\n";

$database->delete('US');
echo 'After delete: ', $database->count('US'), "\n";
