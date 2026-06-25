<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use Bitrix\Highloadblock\HighloadBlockTable;
use YunaWeb\BxMigrations\Exceptions\MigrationException;
use YunaWeb\BxMigrations\Helpers;

final class HighloadBlock
{
    use FieldConstructor;

    /** @var array<string, array<string, string>> */
    private array $langs = [];

    public static function constructDefault(string $name, string $tableName): static
    {
        $instance = new static();
        $instance->fields = [
            'NAME'       => $name,
            'TABLE_NAME' => $tableName,
        ];
        return $instance;
    }

    public function setName(string $name): static
    {
        $this->fields['NAME'] = $name;
        return $this;
    }

    public function setTableName(string $tableName): static
    {
        $this->fields['TABLE_NAME'] = $tableName;
        return $this;
    }

    public function setLang(string $lang, string $name): static
    {
        $this->langs[$lang] = ['NAME' => $name];
        return $this;
    }

    public function add(): int
    {
        $result = HighloadBlockTable::add($this->getFieldsWithDefault());
        if (!$result->isSuccess()) {
            throw new MigrationException(
                'Не удалось создать HL-блок: ' . implode(', ', $result->getErrorMessages())
            );
        }

        $id = (int) $result->getId();

        if (!empty($this->langs)) {
            $this->saveLangs($id);
        }

        return $id;
    }

    public function update(int $id): void
    {
        $result = HighloadBlockTable::update($id, $this->getFieldsWithDefault());
        if (!$result->isSuccess()) {
            throw new MigrationException(
                "Не удалось обновить HL-блок #{$id}: " . implode(', ', $result->getErrorMessages())
            );
        }

        if (!empty($this->langs)) {
            $this->saveLangs($id);
        }
    }

    public static function delete(int $id): void
    {
        $result = HighloadBlockTable::delete($id);
        if (!$result->isSuccess()) {
            throw new MigrationException(
                "Не удалось удалить HL-блок #{$id}: " . implode(', ', $result->getErrorMessages())
            );
        }
    }

    public static function deleteByTableName(string $tableName): void
    {
        $id = Helpers::getHlId($tableName);
        static::delete($id);
    }

    private function saveLangs(int $hlId): void
    {
        foreach ($this->langs as $lang => $fields) {
            $result = \Bitrix\Highloadblock\HighloadBlockLangTable::add(
                array_merge(['ID' => $hlId, 'LID' => $lang], $fields)
            );
            if (!$result->isSuccess()) {
                throw new MigrationException(
                    "Не удалось сохранить язык '{$lang}' для HL-блока #{$hlId}: "
                    . implode(', ', $result->getErrorMessages())
                );
            }
        }
    }
}
