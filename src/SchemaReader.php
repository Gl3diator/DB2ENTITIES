<?php

declare(strict_types=1);

namespace Gl3diator\MysqlDoctrineEntityGenerator;

use PDO;
use RuntimeException;

class SchemaReader
{
    private PDO $pdo;

    public function __construct(array $config)
    {
        if (($config['scheme'] ?? 'mysql') !== 'mysql') {
            throw new RuntimeException('Only mysql/mariadb DATABASE_URL is supported by this script.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['dbName'],
            $config['charset']
        );

        $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    public function fetchTables(): array
    {
        return $this->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function shouldSkipTable(string $table): bool
    {
        $lower = strtolower($table);

        return str_contains($lower, 'migration')
            || str_contains($lower, 'doctrine')
            || str_starts_with($lower, '_');
    }

    public function fetchColumns(string $table, string $dbName): array
    {
        $sql = <<<SQL
            SELECT
                c.COLUMN_NAME,
                c.COLUMN_DEFAULT,
                c.IS_NULLABLE,
                c.DATA_TYPE,
                c.COLUMN_TYPE,
                c.CHARACTER_MAXIMUM_LENGTH,
                c.NUMERIC_PRECISION,
                c.NUMERIC_SCALE,
                c.COLUMN_KEY,
                c.EXTRA
            FROM information_schema.COLUMNS c
            WHERE c.TABLE_SCHEMA = :db AND c.TABLE_NAME = :table
            ORDER BY c.ORDINAL_POSITION
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['db' => $dbName, 'table' => $table]);

        return $stmt->fetchAll() ?: [];
    }

    public function fetchForeignKeys(string $table, string $dbName): array
    {
        $sql = <<<SQL
            SELECT
                kcu.CONSTRAINT_NAME,
                kcu.COLUMN_NAME,
                kcu.REFERENCED_TABLE_NAME,
                kcu.REFERENCED_COLUMN_NAME,
                kcu.ORDINAL_POSITION
            FROM information_schema.KEY_COLUMN_USAGE kcu
            WHERE kcu.TABLE_SCHEMA = :db
              AND kcu.TABLE_NAME = :table
              AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
            ORDER BY kcu.ORDINAL_POSITION
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['db' => $dbName, 'table' => $table]);

        return $stmt->fetchAll() ?: [];
    }

    public function fetchIndexes(string $table, string $dbName): array
    {
        $sql = <<<SQL
            SELECT
                s.INDEX_NAME,
                s.NON_UNIQUE,
                s.COLUMN_NAME,
                s.SEQ_IN_INDEX
            FROM information_schema.STATISTICS s
            WHERE s.TABLE_SCHEMA = :db
              AND s.TABLE_NAME = :table
            ORDER BY s.INDEX_NAME, s.SEQ_IN_INDEX
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['db' => $dbName, 'table' => $table]);

        return $stmt->fetchAll() ?: [];
    }

    public function fetchSingleColumnUniques(array $indexes): array
    {
        $grouped = [];
        foreach ($indexes as $index) {
            if ((int) $index['NON_UNIQUE'] !== 0 || $index['INDEX_NAME'] === 'PRIMARY') {
                continue;
            }
            $grouped[$index['INDEX_NAME']][] = $index['COLUMN_NAME'];
        }

        $singleColumn = [];
        foreach ($grouped as $indexName => $columns) {
            if (count($columns) === 1) {
                $singleColumn[] = $columns[0];
            }
        }

        return array_values(array_unique($singleColumn));
    }
}
