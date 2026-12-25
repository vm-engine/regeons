<?php

declare(strict_types=1);

it('runs every example script', function (string $script, string $expected) {
    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__."/../../examples/{$script}.php").' 2>&1', $output, $status);

    expect($status)->toBe(0, implode("\n", $output))
        ->and(implode("\n", $output))->toContain($expected);
})->with([
    ['reading', 'Los Angeles County'],
    ['search', 'Jawa Barat › Kabupaten Bandung'],
    ['countries', 'MY added'],
    ['database', 'regions in the database'],
]);
