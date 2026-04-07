<?php

declare(strict_types=1);

namespace Gl3diator\MysqlDoctrineEntityGenerator;

use RuntimeException;

class ReverseEngineer
{
    private DatabaseConfigLoader $configLoader;
    private SchemaReader $schemaReader;
    private JoinTableDetector $joinTableDetector;
    private EntityGenerator $entityGenerator;
    private NamingHelper $namingHelper;

    private bool $dryRun = false;
    private bool $force = false;
    private array $onlyTables = [];
    private string $namespace = 'App\\Entity';
    private string $outputDir;

    public function __construct(string $projectRoot)
    {
        $this->outputDir = $projectRoot . '/src/Entity';
        $this->configLoader = new DatabaseConfigLoader();

        $namingHelper = new NamingHelper();
        $typeMapper = new TypeMapper();
        $joinTableDetector = new JoinTableDetector();

        $this->namingHelper = $namingHelper;
        $this->joinTableDetector = $joinTableDetector;
        $this->entityGenerator = new EntityGenerator($typeMapper, $namingHelper, $joinTableDetector);
    }

    public static function getHelp(): string
    {
        return <<<TXT
DB2ENTITIES

Usage:
  php bin/reverse-engineer [options]

Options:
  -h, --help                 Show this help message
  -v, --version              Show version
  --dry-run                  Preview generated entities without writing files
  --force                    Overwrite existing entity files
  --only=table1,table2       Generate only specific tables
  --namespace="App\\Entity"  Set the namespace of generated entities
  --output-dir=src/Entity    Set the output directory for generated entities

Examples:
  php bin/reverse-engineer --help
  php bin/reverse-engineer --version
  
  php bin/reverse-engineer
  php bin/reverse-engineer --dry-run
  php bin/reverse-engineer --only=users,roles
  php bin/reverse-engineer --namespace="App\\Entity"
  php bin/reverse-engineer --output-dir=src/Entity
  php bin/reverse-engineer --force

TXT;
    }
    
    public static function getVersion(string $projectRoot): string
    {
    $gitDir = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.git';

    if (is_dir($gitDir)) {
        $command = sprintf(
            'git -C %s describe --tags --abbrev=0 2>/dev/null',
            escapeshellarg($projectRoot)
        );

        $tag = trim((string) shell_exec($command));

        if ($tag !== '') {
            return "DB2ENTITIES {$tag}\n";
        }
    }

    return "DB2ENTITIES (dev)\n";
    }

    public function parseOptions(array $options): void
    {
        $this->dryRun = array_key_exists('dry-run', $options);
        $this->force = array_key_exists('force', $options);

        if (!empty($options['only'])) {
            $this->onlyTables = array_values(
                array_filter(
                    array_map('trim', explode(',', (string) $options['only']))
                )
            );
        }

        if (isset($options['namespace']) && $options['namespace'] !== '') {
            $this->namespace = (string) $options['namespace'];
        }

        if (isset($options['output-dir']) && $options['output-dir'] !== '') {
            $this->outputDir = (string) $options['output-dir'];
        }
    }

    public function run(string $projectRoot): void
    {
        if (!is_dir($this->outputDir) && !$this->dryRun) {
            if (!mkdir($this->outputDir, 0775, true) && !is_dir($this->outputDir)) {
                throw new RuntimeException(sprintf('Failed to create output directory: %s', $this->outputDir));
            }
        }

        $config = $this->configLoader->load($projectRoot);
        $this->schemaReader = new SchemaReader($config);

        echo "Connected to {$config['dbName']} on {$config['host']}:{$config['port']}\n";

        $tables = $this->schemaReader->fetchTables();
        if ($this->onlyTables !== []) {
            $tables = array_values(array_intersect($tables, $this->onlyTables));
        }

        if ($tables === []) {
            throw new RuntimeException('No tables found for reverse engineering.');
        }

        $tableMeta = [];
        foreach ($tables as $table) {
            if ($this->schemaReader->shouldSkipTable($table)) {
                continue;
            }

            $columns = $this->schemaReader->fetchColumns($table, $config['dbName']);
            $foreignKeys = $this->schemaReader->fetchForeignKeys($table, $config['dbName']);
            $indexes = $this->schemaReader->fetchIndexes($table, $config['dbName']);
            $primaryKeyColumns = array_values(array_map(
                fn(array $row) => $row['COLUMN_NAME'],
                array_filter($columns, fn(array $col) => $col['COLUMN_KEY'] === 'PRI')
            ));

            $tableMeta[$table] = [
                'table' => $table,
                'className' => $this->namingHelper->pascalCase($table),
                'columns' => $columns,
                'foreignKeys' => $foreignKeys,
                'indexes' => $indexes,
                'primaryKeyColumns' => $primaryKeyColumns,
                'uniqueColumns' => $this->schemaReader->fetchSingleColumnUniques($indexes),
            ];
        }

        $manyToMany = $this->joinTableDetector->detectPureJoinTables($tableMeta);

        foreach ($tableMeta as $table => $meta) {
            if (isset($manyToMany[$table])) {
                echo "Join table detected: {$table}\n";
            }
        }

        foreach ($tableMeta as $table => $meta) {
            if (isset($manyToMany[$table])) {
                continue;
            }

            $code = $this->entityGenerator->generateEntityCode(
                $meta,
                $tableMeta,
                $manyToMany,
                $this->namespace
            );

            $target = rtrim($this->outputDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $meta['className'] . '.php';

            if ($this->dryRun) {
                echo "\n===== {$meta['className']} ({$table}) =====\n";
                echo $code . "\n";
                continue;
            }

            if (file_exists($target) && !$this->force) {
                echo "Skipping existing file: {$target} (use --force to overwrite)\n";
                continue;
            }

            file_put_contents($target, $code);
            echo "Generated {$target}\n";
        }

        echo $this->dryRun ? "\nDry run complete.\n" : "\nGeneration complete.\n";
    }
}
