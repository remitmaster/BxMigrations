<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use YunaWeb\BxMigrations\Exceptions\MigrationException;

final class IBlockPropertyEnum
{
    use FieldConstructor;

    public static function constructDefault(int $propertyId, string $value): static
    {
        $instance = new static();
        $instance->fields = [
            'PROPERTY_ID' => $propertyId,
            'VALUE'       => $value,
            'SORT'        => 100,
            'DEF'         => 'N',
        ];
        return $instance;
    }

    public function setPropertyId(int $propertyId): static
    {
        $this->fields['PROPERTY_ID'] = $propertyId;
        return $this;
    }

    public function setValue(string $value): static
    {
        $this->fields['VALUE'] = $value;
        return $this;
    }

    public function setXmlId(string $xmlId): static
    {
        $this->fields['XML_ID'] = $xmlId;
        return $this;
    }

    public function setSort(int $sort): static
    {
        $this->fields['SORT'] = $sort;
        return $this;
    }

    public function setDef(string $def): static
    {
        $this->fields['DEF'] = $def;
        return $this;
    }

    public function add(): int
    {
        $enum = new \CIBlockPropertyEnum();
        $id = $enum->Add($this->getFieldsWithDefault());
        if (!$id) {
            throw new MigrationException('Не удалось создать значение списка свойства');
        }
        return (int) $id;
    }

    public function update(int $id): void
    {
        $enum = new \CIBlockPropertyEnum();
        if (!$enum->Update($id, $this->getFieldsWithDefault())) {
            throw new MigrationException("Не удалось обновить значение списка #{$id}");
        }
    }

    public static function delete(int $id): void
    {
        if (!\CIBlockPropertyEnum::Delete($id)) {
            throw new MigrationException("Не удалось удалить значение списка #{$id}");
        }
    }
}
