<?php

declare(strict_types=1);

namespace Gl3diator\MysqlDoctrineEntityGenerator;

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

    public function parseOptions(array $options): void
    {
        $this->dryRun = array_key_exists('dry-run', $options);
        $this->force = array_key_exists('force', $options);

        if (!empty($options['only'])) {
            $this->onlyTables = array_values(array_filter(array_map('trim', explode(',', (string) $options['only']))));
        }

        if (isset($options['namespace'])) {
            $this->namespace = (string) $options['namespace'];
        }

        if (isset($options['output-dir'])) {
            $this->outputDir = (string) $options['output-dir'];
        }
    }

    public function run(string $projectRoot): void
    {
        if (!is_dir($this->outputDir) && !$this->dryRun) {
            mkdir($this->outputDir, 0775, true);
        }

        $config = $this->configLoader->load($projectRoot);
        $this->schemaReader = new SchemaReader($config);

        echo "Connected to {$config['dbName']} on {$config['host']}:{$config['port']}\n";

        $tables = $this->schemaReader->fetchTables();
        if ($this->onlyTables !== []) {
            $tables = array_values(array_intersect($tables, $this->onlyTables));
        }

        if ($tables === []) {
            fwrite(STDERR, "No tables found for reverse engineering.\n");
            exit(1);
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

            $code = $this->entityGenerator->generateEntityCode($meta, $tableMeta, $manyToMany, $this->namespace);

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
