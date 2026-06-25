<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use YunaWeb\BxMigrations\Exceptions\MigrationException;

final class IBlockProperty
{
    use FieldConstructor;

    public static function constructDefault(string $code, string $name, int $iblockId): static
    {
        $instance = new static();
        $instance->fields = [
            'CODE'          => $code,
            'NAME'          => $name,
            'IBLOCK_ID'     => $iblockId,
            'ACTIVE'        => 'Y',
            'SORT'          => 500,
            'PROPERTY_TYPE' => 'S',
            'MULTIPLE'      => 'N',
        ];
        return $instance;
    }

    public function setCode(string $code): static
    {
        $this->fields['CODE'] = $code;
        return $this;
    }

    public function setName(string $name): static
    {
        $this->fields['NAME'] = $name;
        return $this;
    }

    public function setActive(string $active): static
    {
        $this->fields['ACTIVE'] = $active;
        return $this;
    }

    public function setSort(int $sort): static
    {
        $this->fields['SORT'] = $sort;
        return $this;
    }

    public function setIblockId(int $iblockId): static
    {
        $this->fields['IBLOCK_ID'] = $iblockId;
        return $this;
    }

    public function setXmlId(string $xmlId): static
    {
        $this->fields['XML_ID'] = $xmlId;
        return $this;
    }

    /** @param string $type S|N|F|L|E|G */
    public function setPropertyType(string $type): static
    {
        $this->fields['PROPERTY_TYPE'] = $type;
        return $this;
    }

    public function setPropertyTypeList(array $values = [], string $listType = 'L', int $multipleCnt = 5): static
    {
        $this->fields['PROPERTY_TYPE'] = 'L';
        $this->fields['LIST_TYPE'] = $listType;
        $this->fields['MULTIPLE_CNT'] = $multipleCnt;
        if (!empty($values)) {
            $this->fields['VALUES'] = $values;
        }
        return $this;
    }

    public function setPropertyTypeFile(string $fileType = ''): static
    {
        $this->fields['PROPERTY_TYPE'] = 'F';
        $this->fields['FILE_TYPE'] = $fileType;
        return $this;
    }

    public function setPropertyTypeIblock(string $type, int $linkIblockId): static
    {
        $this->fields['PROPERTY_TYPE'] = $type; // E или G
        $this->fields['LINK_IBLOCK_ID'] = $linkIblockId;
        return $this;
    }

    public function setPropertyTypeHl(string $tableName): static
    {
        $this->fields['PROPERTY_TYPE'] = 'S';
        $this->fields['USER_TYPE'] = 'directory';
        $this->fields['USER_TYPE_SETTINGS'] = ['TABLE_NAME' => $tableName];
        return $this;
    }

    public function setMultiple(string $multiple): static
    {
        $this->fields['MULTIPLE'] = $multiple;
        return $this;
    }

    public function setMultipleCnt(int $cnt): static
    {
        $this->fields['MULTIPLE_CNT'] = $cnt;
        return $this;
    }

    public function setDefaultValue(mixed $value): static
    {
        $this->fields['DEFAULT_VALUE'] = $value;
        return $this;
    }

    public function setRowCount(int $count): static
    {
        $this->fields['ROW_COUNT'] = $count;
        return $this;
    }

    public function setColCount(int $count): static
    {
        $this->fields['COL_COUNT'] = $count;
        return $this;
    }

    public function setListType(string $type): static
    {
        $this->fields['LIST_TYPE'] = $type;
        return $this;
    }

    public function setFileType(string $type): static
    {
        $this->fields['FILE_TYPE'] = $type;
        return $this;
    }

    public function setLinkIblockId(int $id): static
    {
        $this->fields['LINK_IBLOCK_ID'] = $id;
        return $this;
    }

    public function setSearchable(string $value): static
    {
        $this->fields['SEARCHABLE'] = $value;
        return $this;
    }

    public function setFiltrable(string $value): static
    {
        $this->fields['FILTRABLE'] = $value;
        return $this;
    }

    public function setWithDescription(string $value): static
    {
        $this->fields['WITH_DESCRIPTION'] = $value;
        return $this;
    }

    public function setIsRequired(string $value): static
    {
        $this->fields['IS_REQUIRED'] = $value;
        return $this;
    }

    public function setUserType(string $userType): static
    {
        $this->fields['USER_TYPE'] = $userType;
        return $this;
    }

    public function setUserTypeSettings(array $settings): static
    {
        $this->fields['USER_TYPE_SETTINGS'] = $settings;
        return $this;
    }

    public function setHint(string $hint): static
    {
        $this->fields['HINT'] = $hint;
        return $this;
    }

    public function add(): int
    {
        $prop = new \CIBlockProperty();
        $id = $prop->Add($this->getFieldsWithDefault());
        if (!$id) {
            throw new MigrationException('Не удалось создать свойство ИБ: ' . $prop->LAST_ERROR);
        }
        return (int) $id;
    }

    public function update(int $id): void
    {
        $prop = new \CIBlockProperty();
        if (!$prop->Update($id, $this->getFieldsWithDefault())) {
            throw new MigrationException("Не удалось обновить свойство ИБ #{$id}: " . $prop->LAST_ERROR);
        }
    }

    public static function delete(int $id): void
    {
        if (!\CIBlockProperty::Delete($id)) {
            throw new MigrationException("Не удалось удалить свойство ИБ #{$id}");
        }
    }
}
