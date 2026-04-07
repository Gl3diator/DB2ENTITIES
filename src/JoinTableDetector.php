<?php

declare(strict_types=1);

namespace Gl3diator\MysqlDoctrineEntityGenerator;

class JoinTableDetector
{
    public function detectPureJoinTables(array $tableMeta): array
    {
        $joinTables = [];

        foreach ($tableMeta as $table => $meta) {
            $fkColumns = array_values(array_map(fn(array $fk) => $fk['COLUMN_NAME'], $meta['foreignKeys']));
            $allColumnNames = array_values(array_map(fn(array $col) => $col['COLUMN_NAME'], $meta['columns']));
            $nonFkColumns = array_values(array_diff($allColumnNames, $fkColumns));

            $hasExactlyTwoFks = count($meta['foreignKeys']) === 2;
            $onlyFkColumns = count($nonFkColumns) === 0;
            $pkMatchesFks = count(array_diff($meta['primaryKeyColumns'], $fkColumns)) === 0
                && count(array_diff($fkColumns, $meta['primaryKeyColumns'])) === 0;

            if ($hasExactlyTwoFks && $onlyFkColumns && $pkMatchesFks) {
                $joinTables[$table] = [
                    'table' => $table,
                    'left' => $meta['foreignKeys'][0],
                    'right' => $meta['foreignKeys'][1],
                ];
            }
        }

        return $joinTables;
    }

    public function determineOwningSideTable(string $joinTable, string $leftTable, string $rightTable): string
    {
        $joinTableLower = strtolower($joinTable);
        $leftPos = strpos($joinTableLower, strtolower($leftTable));
        $rightPos = strpos($joinTableLower, strtolower($rightTable));

        if ($leftPos !== false && $rightPos !== false) {
            return $leftPos <= $rightPos ? $leftTable : $rightTable;
        }

        if ($leftPos !== false) {
            return $leftTable;
        }

        if ($rightPos !== false) {
            return $rightTable;
        }

        return $leftTable;
    }
}
