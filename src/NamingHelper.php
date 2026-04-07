<?php

declare(strict_types=1);

namespace Gl3diator\MysqlDoctrineEntityGenerator;

class NamingHelper
{
    public function pascalCase(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (str_contains($value, '_') === false && preg_match('/[A-Z]/', $value)) {
            return preg_replace('/[^a-zA-Z0-9]/', '', $value) ?? $value;
        }

        $value = preg_replace('/[^a-zA-Z0-9_]+/', '_', $value) ?? $value;
        $parts = array_filter(explode('_', strtolower($value)));

        return implode('', array_map(static fn(string $part): string => ucfirst($part), $parts));
    }

    public function camelCase(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (str_contains($value, '_') === false && preg_match('/[A-Z]/', $value)) {
            return lcfirst($value);
        }

        $pascal = $this->pascalCase($value);

        return lcfirst($pascal);
    }

    public function pluralize(string $word): string
    {
        if (preg_match('/(s|x|z|ch|sh)$/i', $word)) {
            return $word . 'es';
        }
        if (preg_match('/y$/i', $word)) {
            return substr($word, 0, -1) . 'ies';
        }
        return $word . 's';
    }

    public function relationPropertyName(string $columnName, string $targetClass): string
    {
        $base = preg_replace('/_id$/', '', $columnName) ?? $columnName;
        $baseCamel = $this->camelCase($base);

        if ($baseCamel === 'id' || $baseCamel === '') {
            return lcfirst($targetClass);
        }

        return $baseCamel;
    }

    public function getterName(string $propertyName, string $phpType): string
    {
        if ($phpType === 'bool') {
            return 'is' . ucfirst($propertyName);
        }

        return 'get' . ucfirst($propertyName);
    }
}
