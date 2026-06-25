<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations;

use Bitrix\Main\Application;
use YunaWeb\BxMigrations\Exceptions\MigrationException;

class Helpers
{
    public static function studly(string $value): string
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $value)));
    }

    /** @return string[] */
    public static function rGlob(string $dir, string $pattern = '*.php'): array
    {
        $results = glob("{$dir}/{$pattern}") ?: [];
        foreach (glob("{$dir}/*", GLOB_ONLYDIR) ?: [] as $subDir) {
            $results = array_merge($results, self::rGlob($subDir, $pattern));
        }
        return $results;
    }

    /**
     * Extracts migration class name from file name.
     * File: 2026_06_25_143022_123456_add_catalog_property.php
     * Class: AddCatalogProperty20260625143022123456
     */
    public static function getClassNameFromFile(string $fileName): string
    {
        $base = basename($fileName, '.php');
        $parts = explode('_', $base);

        $dateParts = array_slice($parts, 0, 5);
        $nameParts = array_slice($parts, 5);

        return self::studly(implode('_', $nameParts) . '_' . implode('_', $dateParts));
    }

    public static function getHlId(string $tableName): int
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $result = $connection->query(
            "SELECT ID FROM b_hlblock_entity WHERE TABLE_NAME = '" . $helper->forSql($tableName) . "' LIMIT 1"
        );

        if ($row = $result->fetch()) {
            return (int) $row['ID'];
        }

        throw new MigrationException("HL-блок с таблицей '{$tableName}' не найден");
    }

    public static function getFieldId(string $entity, string $fieldName): int
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $result = $connection->query(
            "SELECT ID FROM b_user_field WHERE ENTITY_ID = '" . $helper->forSql($entity)
            . "' AND FIELD_NAME = '" . $helper->forSql($fieldName) . "' LIMIT 1"
        );

        if ($row = $result->fetch()) {
            return (int) $row['ID'];
        }

        throw new MigrationException("UF '{$fieldName}' для сущности '{$entity}' не найден");
    }
}
