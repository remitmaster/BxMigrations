<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\BaseMigrations;

use Bitrix\Main\Application;
use Bitrix\Main\DB\Connection;
use YunaWeb\BxMigrations\Exceptions\MigrationException;
use YunaWeb\BxMigrations\Helpers;
use YunaWeb\BxMigrations\Interfaces\MigrationInterface;

abstract class BitrixMigration implements MigrationInterface
{
    protected Connection $db;

    public function __construct()
    {
        $this->db = Application::getConnection();
    }

    public function useTransaction(bool $default = false): bool
    {
        return $default;
    }

    public function getIblockIdByCode(string $code, string $type = ''): int
    {
        $filter = ['CODE' => $code, 'CHECK_PERMISSIONS' => 'N'];
        if ($type !== '') {
            $filter['IBLOCK_TYPE_ID'] = $type;
        }

        $result = \CIBlock::GetList([], $filter);
        if ($iblock = $result->Fetch()) {
            return (int) $iblock['ID'];
        }

        throw new MigrationException("Инфоблок с кодом '{$code}' не найден");
    }

    public function deleteIblockByCode(string $code): void
    {
        $id = $this->getIblockIdByCode($code);
        if (!\CIBlock::Delete($id)) {
            throw new MigrationException("Не удалось удалить инфоблок '{$code}'");
        }
    }

    public function addIblockElementProperty(array $fields): int
    {
        $prop = new \CIBlockProperty();
        $id = $prop->Add($fields);

        if (!$id) {
            throw new MigrationException('Не удалось добавить свойство ИБ: ' . $prop->LAST_ERROR);
        }

        return (int) $id;
    }

    public function deleteIblockElementPropertyByCode(int $iblockId, string $code): void
    {
        $result = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => $code]);
        if ($prop = $result->Fetch()) {
            \CIBlockProperty::Delete((int) $prop['ID']);
        }
    }

    public function addUF(array $fields): int
    {
        $uField = new \CUserTypeEntity();
        $id = $uField->Add($fields);

        if (!$id) {
            throw new MigrationException('Не удалось добавить пользовательское поле');
        }

        return (int) $id;
    }

    public function getUFIdByCode(string $entity, string $code): int
    {
        return Helpers::getFieldId($entity, $code);
    }
}
