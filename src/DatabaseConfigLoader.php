<?php

declare(strict_types=1);

namespace Gl3diator\MysqlDoctrineEntityGenerator;

use RuntimeException;

class DatabaseConfigLoader
{
    public function load(string $projectRoot): array
    {
        $envFiles = [$projectRoot . '/.env.local', $projectRoot . '/.env'];
        $databaseUrl = null;

        foreach ($envFiles as $file) {
            if (!is_file($file)) {
                continue;
            }

            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                if (str_starts_with($line, 'DATABASE_URL=')) {
                    $databaseUrl = trim(substr($line, strlen('DATABASE_URL=')));
                    $databaseUrl = trim($databaseUrl, "\"'");
                }
            }

            if ($databaseUrl !== null) {
                break;
            }
        }

        if ($databaseUrl === null) {
            throw new RuntimeException('DATABASE_URL not found in .env.local or .env');
        }

        $parts = parse_url($databaseUrl);
        if ($parts === false) {
            throw new RuntimeException('Invalid DATABASE_URL');
        }

        parse_str($parts['query'] ?? '', $query);

        return [
            'scheme' => $parts['scheme'] ?? 'mysql',
            'host' => $parts['host'] ?? '127.0.0.1',
            'port' => (int) ($parts['port'] ?? 3306),
            'dbName' => isset($parts['path']) ? ltrim($parts['path'], '/') : '',
            'user' => urldecode($parts['user'] ?? ''),
            'pass' => urldecode($parts['pass'] ?? ''),
            'charset' => $query['charset'] ?? 'utf8mb4',
        ];
    }
}
