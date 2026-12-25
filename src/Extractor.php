<?php

declare(strict_types=1);

namespace VmEngine\Regeons;

use RuntimeException;

/**
 * Turns a bundle (gzipped `code,name` CSV) into a country's JSON files. The number of dots in a
 * code is its depth; a row whose code is `@<region code>` holds a postal code of that region.
 * Rows whose parent is missing are dropped.
 */
final class Extractor
{
    public static function extract(string $bundle, string $directory): void
    {
        [$regions, $postalCodes] = self::read($bundle);

        // Build beside the target and rename, so a failed run leaves no half country behind.
        $partial = $directory.'.partial';
        Regeons::delete($partial);
        mkdir($partial);

        $index = [];
        foreach ($regions[''] ?? [] as [$code, $name]) {
            $index[] = ['code' => $code, 'name' => $name];
            self::write("{$partial}/{$code}.json", self::node($code, $name, $regions, $postalCodes));
        }
        self::write($partial.'/index.json', $index);

        Regeons::delete($directory);
        rename($partial, $directory) ?: throw new RuntimeException("Cannot write {$directory}.");
    }

    /** @return array{array<string, list<array{string, string}>>, array<string, list<string>>} regions and postal codes by parent code */
    private static function read(string $bundle): array
    {
        $handle = fopen('compress.zlib://'.$bundle, 'r') ?: throw new RuntimeException("Cannot read {$bundle}.");
        fgetcsv($handle, escape: ''); // header

        $regions = $postalCodes = [];
        while (($row = fgetcsv($handle, escape: '')) !== false) {
            [$code, $name] = [trim((string) $row[0]), trim((string) ($row[1] ?? ''))];
            if ($code === '' || $name === '') {
                continue;
            }
            if ($code[0] === '@') {
                $postalCodes[substr($code, 1)][] = $name;

                continue;
            }
            $dot = strrpos($code, '.');
            $regions[$dot === false ? '' : substr($code, 0, $dot)][] = [$code, $name];
        }
        fclose($handle);

        foreach ($regions as &$siblings) {
            usort($siblings, fn (array $a, array $b): int => strnatcasecmp($a[1], $b[1]));
        }

        return [$regions, $postalCodes];
    }

    /**
     * @param  array<string, list<array{string, string}>>  $regions
     * @param  array<string, list<string>>  $postalCodes
     * @return array<string, mixed>
     */
    private static function node(string $code, string $name, array $regions, array $postalCodes): array
    {
        $node = ['code' => $code, 'name' => $name];
        foreach ($regions[$code] ?? [] as [$childCode, $childName]) {
            $node['children'][] = self::node($childCode, $childName, $regions, $postalCodes);
        }
        if (isset($postalCodes[$code])) {
            $node['postal_codes'] = $postalCodes[$code];
        }

        return $node;
    }

    /** @param  array<mixed>  $data */
    private static function write(string $file, array $data): void
    {
        file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))
            ?: throw new RuntimeException("Cannot write {$file}.");
    }
}
