<?php

declare(strict_types=1);

namespace VmEngine\Regeons\Database;

use PDO;
use PDOStatement;
use Throwable;
use VmEngine\Regeons\Country;
use VmEngine\Regeons\Regeons;

/**
 * Loads the enabled countries into SQLite, MySQL/MariaDB or PostgreSQL. Safe to run again: rows are
 * matched by code, names are updated and ids never change. import() deletes nothing, so saved ids stay valid.
 */
final class Importer
{
    public function __construct(private readonly PDO $pdo, private readonly string $prefix = '') {}

    /** @param  list<string>  $codes  empty = every enabled country */
    public function import(array $codes = []): void
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Inside a caller's transaction the caller owns the schema: DDL would commit it on MySQL.
        if ($this->pdo->inTransaction()) {
            $this->load($codes);

            return;
        }

        $this->createTables();
        $this->pdo->beginTransaction();
        try {
            $this->load($codes);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();

            throw $exception;
        }
    }

    /** How many of the country's regions are in the database; 0 when the tables don't exist. */
    public function count(string $code): int
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if (! $this->hasTables()) {
            return 0;
        }
        $p = $this->prefix;
        $statement = $this->pdo->prepare("SELECT COUNT(*) FROM {$p}regions r
            JOIN {$p}region_countries c ON c.id = r.country_id WHERE c.code = ?");
        $statement->execute([strtoupper($code)]);

        return (int) $statement->fetchColumn();
    }

    /** Deletes the country's regions and postal codes; the country row stays. Foreign keys decide what happens to yours. */
    public function delete(string $code): void
    {
        if ($this->count($code) === 0) {
            return;
        }
        $p = $this->prefix;
        $country = "(SELECT id FROM {$p}region_countries WHERE code = ?)";
        $own = ! $this->pdo->inTransaction() && $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("DELETE FROM {$p}region_postal_codes WHERE region_id IN
                (SELECT id FROM {$p}regions WHERE country_id = {$country})")->execute([strtoupper($code)]);
            // Deepest level first: SQLite connections often have cascades switched off.
            $level = $this->pdo->prepare("SELECT MAX(level) FROM {$p}regions WHERE country_id = {$country}");
            $level->execute([strtoupper($code)]);
            $delete = $this->pdo->prepare("DELETE FROM {$p}regions WHERE country_id = {$country} AND level = ?");
            for ($depth = (int) $level->fetchColumn(); $depth > 0; $depth--) {
                $delete->execute([strtoupper($code), $depth]);
            }
            if ($own) {
                $this->pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($own) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function hasTables(): bool
    {
        $query = match ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) {
            'mysql' => 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
            'pgsql' => 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?',
            default => "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?",
        };
        $statement = $this->pdo->prepare($query);
        $statement->execute([$this->prefix.'regions']);

        return (int) $statement->fetchColumn() > 0;
    }

    /** @param  list<string>  $codes */
    private function load(array $codes): void
    {
        $countryIds = $this->importCountries();
        foreach ($codes ?: Regeons::enabled() as $code) {
            $country = Regeons::country($code);
            $this->importRegions($country, $countryIds[$country->code]);
        }
    }

    /** Same tables as the Laravel migration, for projects without Laravel. */
    private function createTables(): void
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $id = match ($driver) {
            'mysql' => 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY',
            'pgsql' => 'BIGSERIAL PRIMARY KEY',
            default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
        };
        $key = $driver === 'mysql' ? 'BIGINT UNSIGNED' : 'BIGINT';
        $p = $this->prefix;

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS {$p}region_countries (id {$id}, code CHAR(2) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL)");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS {$p}regions (id {$id},
            country_id {$key} NOT NULL,
            parent_id {$key} NULL,
            level SMALLINT NOT NULL, code VARCHAR(20) NOT NULL, name VARCHAR(150) NOT NULL,
            UNIQUE (country_id, code),
            FOREIGN KEY (country_id) REFERENCES {$p}region_countries (id) ON DELETE CASCADE,
            FOREIGN KEY (parent_id) REFERENCES {$p}regions (id) ON DELETE CASCADE)");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS {$p}region_postal_codes (id {$id},
            region_id {$key} NOT NULL,
            code VARCHAR(20) NOT NULL, UNIQUE (region_id, code),
            FOREIGN KEY (region_id) REFERENCES {$p}regions (id) ON DELETE CASCADE)");
    }

    /** @return array<string, int> code => id */
    private function importCountries(): array
    {
        $table = $this->prefix.'region_countries';
        $existing = [];
        foreach ($this->pdo->query("SELECT id, code, name FROM {$table}") ?: [] as $row) {
            $existing[$row['code']] = [(int) $row['id'], $row['name']];
        }

        $insert = $this->pdo->prepare("INSERT INTO {$table} (code, name) VALUES (?, ?)");
        $update = $this->pdo->prepare("UPDATE {$table} SET name = ? WHERE id = ?");
        $ids = [];
        foreach (Regeons::countries() as $code => $name) {
            [$id, $current] = $existing[$code] ?? [null, null];
            if ($id === null) {
                $insert->execute([$code, $name]);
                $id = (int) $this->pdo->lastInsertId();
            } elseif ($current !== $name) {
                $update->execute([$name, $id]);
            }
            $ids[$code] = $id;
        }

        return $ids;
    }

    private function importRegions(Country $country, int $countryId): void
    {
        $p = $this->prefix;
        $statements = [
            'insert' => $this->pdo->prepare("INSERT INTO {$p}regions (country_id, parent_id, level, code, name) VALUES (?, ?, ?, ?, ?)"),
            'update' => $this->pdo->prepare("UPDATE {$p}regions SET name = ? WHERE id = ?"),
            'postal' => $this->pdo->prepare("INSERT INTO {$p}region_postal_codes (region_id, code) VALUES (?, ?)"),
        ];
        $select = $this->pdo->prepare("SELECT id, code, name FROM {$p}regions WHERE country_id = ? AND (code = ? OR code LIKE ?)");
        $selectPostal = $this->pdo->prepare("SELECT c.region_id, c.code FROM {$p}region_postal_codes c
            JOIN {$p}regions r ON r.id = c.region_id WHERE r.country_id = ? AND (r.code = ? OR r.code LIKE ?)");

        // One top-level region at a time keeps memory flat.
        foreach ($country->tree() as $top) {
            $match = [$countryId, $top['code'], $top['code'].'.%'];

            $select->execute($match);
            $existing = [];
            foreach ($select->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $existing[$row['code']] = [(int) $row['id'], $row['name']];
            }

            $selectPostal->execute($match);
            $postal = [];
            foreach ($selectPostal->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $postal[$row['region_id']][$row['code']] = true;
            }

            $this->importNode($top, $countryId, null, 1, $existing, $postal, $statements);
        }
    }

    /**
     * @param  array<mixed>  $node  see Country::tree()
     * @param  array<string, array{int, string}>  $existing
     * @param  array<int, array<string, true>>  $postal
     * @param  array{insert: PDOStatement, update: PDOStatement, postal: PDOStatement}  $statements
     */
    private function importNode(array $node, int $countryId, ?int $parentId, int $level, array $existing, array $postal, array $statements): void
    {
        [$id, $name] = $existing[$node['code']] ?? [null, null];
        if ($id === null) {
            $statements['insert']->execute([$countryId, $parentId, $level, $node['code'], $node['name']]);
            $id = (int) $this->pdo->lastInsertId();
        } elseif ($name !== $node['name']) {
            $statements['update']->execute([$node['name'], $id]);
        }

        foreach ($node['postal_codes'] ?? [] as $code) {
            if (! isset($postal[$id][$code])) {
                $statements['postal']->execute([$id, $code]);
            }
        }

        foreach ($node['children'] ?? [] as $child) {
            $this->importNode($child, $countryId, $id, $level + 1, $existing, $postal, $statements);
        }
    }
}
