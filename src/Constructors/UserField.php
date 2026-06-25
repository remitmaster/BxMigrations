<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use YunaWeb\BxMigrations\Exceptions\MigrationException;
use YunaWeb\BxMigrations\Helpers;

final class UserField
{
    use FieldConstructor;

    public static function constructDefault(string $entityId, string $fieldName): static
    {
        $instance = new static();
        $name = str_starts_with(strtoupper($fieldName), 'UF_') ? $fieldName : "UF_{$fieldName}";
        $instance->fields = [
            'ENTITY_ID'    => $entityId,
            'FIELD_NAME'   => $name,
            'USER_TYPE_ID' => 'string',
            'SORT'         => 100,
            'MULTIPLE'     => 'N',
            'MANDATORY'    => 'N',
        ];
        return $instance;
    }

    public function setEntityId(string $entityId): static
    {
        $this->fields['ENTITY_ID'] = $entityId;
        return $this;
    }

    public function setFieldName(string $fieldName): static
    {
        $this->fields['FIELD_NAME'] = str_starts_with(strtoupper($fieldName), 'UF_')
            ? $fieldName
            : "UF_{$fieldName}";
        return $this;
    }

    /** @param string $type string|integer|double|boolean|datetime|date|file|enumeration|url|... */
    public function setUserType(string $type): static
    {
        $this->fields['USER_TYPE_ID'] = $type;
        return $this;
    }

    public function setUserTypeHL(string $tableName, string $showField = 'UF_NAME'): static
    {
        $this->fields['USER_TYPE_ID'] = 'hlblock';
        $this->fields['SETTINGS'] = [
            'HLBLOCK_ID'  => Helpers::getHlId($tableName),
            'HLFIELD_ID'  => $showField,
        ];
        return $this;
    }

    public function setUserTypeIblockSection(int $iblockId): static
    {
        $this->fields['USER_TYPE_ID'] = 'iblock_section';
        $this->fields['SETTINGS'] = ['IBLOCK_ID' => $iblockId];
        return $this;
    }

    public function setUserTypeIblockElement(int $iblockId): static
    {
        $this->fields['USER_TYPE_ID'] = 'iblock_element';
        $this->fields['SETTINGS'] = ['IBLOCK_ID' => $iblockId];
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

    public function setMultiple(string $multiple): static
    {
        $this->fields['MULTIPLE'] = $multiple;
        return $this;
    }

    public function setMandatory(string $mandatory): static
    {
        $this->fields['MANDATORY'] = $mandatory;
        return $this;
    }

    public function setShowFilter(string $value): static
    {
        $this->fields['SHOW_FILTER'] = $value;
        return $this;
    }

    public function setShowInList(string $value): static
    {
        $this->fields['SHOW_IN_LIST'] = $value;
        return $this;
    }

    public function setEditInList(string $value): static
    {
        $this->fields['EDIT_IN_LIST'] = $value;
        return $this;
    }

    public function setIsSearchable(string $value): static
    {
        $this->fields['IS_SEARCHABLE'] = $value;
        return $this;
    }

    public function setSettings(array $settings): static
    {
        $this->fields['SETTINGS'] = $settings;
        return $this;
    }

    public function setLangDefault(string $lang, string $label): static
    {
        $this->fields['EDIT_FORM_LABEL'][$lang] = $label;
        $this->fields['LIST_COLUMN_LABEL'][$lang] = $label;
        return $this;
    }

    public function setLangForm(string $lang, string $label): static
    {
        $this->fields['EDIT_FORM_LABEL'][$lang] = $label;
        return $this;
    }

    public function setLangColumn(string $lang, string $label): static
    {
        $this->fields['LIST_COLUMN_LABEL'][$lang] = $label;
        return $this;
    }

    public function setLangFilter(string $lang, string $label): static
    {
        $this->fields['LIST_FILTER_LABEL'][$lang] = $label;
        return $this;
    }

    public function setLangHelp(string $lang, string $text): static
    {
        $this->fields['HELP_MESSAGE'][$lang] = $text;
        return $this;
    }

    public function setLangError(string $lang, string $text): static
    {
        $this->fields['ERROR_MESSAGE'][$lang] = $text;
        return $this;
    }

    public function add(): int
    {
        $uField = new \CUserTypeEntity();
        $id = $uField->Add($this->getFieldsWithDefault());
        if (!$id) {
            throw new MigrationException('Не удалось добавить пользовательское поле');
        }
        return (int) $id;
    }

    public function update(int $id): void
    {
        $uField = new \CUserTypeEntity();
        if (!$uField->Update($id, $this->getFieldsWithDefault())) {
            throw new MigrationException("Не удалось обновить пользовательское поле #{$id}");
        }
    }

    public static function delete(int $id): void
    {
        $uField = new \CUserTypeEntity();
        if (!$uField->Delete($id)) {
            throw new MigrationException("Не удалось удалить пользовательское поле #{$id}");
        }
    }
}
