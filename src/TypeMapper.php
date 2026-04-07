<?php

declare(strict_types=1);

namespace Gl3diator\MysqlDoctrineEntityGenerator;

class TypeMapper
{
    public function mapColumnTypes(array $column): array
    {
        $dataType = strtolower((string) $column['DATA_TYPE']);
        $columnType = strtolower((string) $column['COLUMN_TYPE']);
        $args = [];

        switch ($dataType) {
            case 'bigint':
                return ['string', 'bigint', []];

            case 'tinyint':
                if ($columnType === 'tinyint(1)') {
                    return ['bool', 'boolean', []];
                }

                return ['int', 'smallint', []];

            case 'smallint':
                return ['int', 'smallint', []];

            case 'int':
            case 'integer':
            case 'mediumint':
                return ['int', 'integer', []];

            case 'decimal':
            case 'numeric':
                if ($column['NUMERIC_PRECISION']) {
                    $args[] = 'precision: ' . (int) $column['NUMERIC_PRECISION'];
                }
                if ($column['NUMERIC_SCALE'] !== null) {
                    $args[] = 'scale: ' . (int) $column['NUMERIC_SCALE'];
                }

                return ['string', 'decimal', $args];

            case 'float':
                return ['float', 'float', []];

            case 'double':
                return ['float', 'float', []];

            case 'datetime':
            case 'timestamp':
                return ['\DateTimeInterface', 'datetime', []];

            case 'date':
                return ['\DateTimeInterface', 'date', []];

            case 'time':
                return ['\DateTimeInterface', 'time', []];

            case 'text':
            case 'mediumtext':
            case 'longtext':
                return ['string', 'text', []];

            case 'enum':
                $args[] = "columnDefinition: \"" . addcslashes(strtoupper($column['COLUMN_TYPE']), "\\\"") . "\"";
                return ['string', 'string', $args];

            case 'char':
            case 'varchar':
            default:
                if ($column['CHARACTER_MAXIMUM_LENGTH']) {
                    $args[] = 'length: ' . (int) $column['CHARACTER_MAXIMUM_LENGTH'];
                }
                return ['string', 'string', $args];
        }
    }
}
