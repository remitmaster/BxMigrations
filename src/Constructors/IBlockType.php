<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use YunaWeb\BxMigrations\Exceptions\MigrationException;

final class IBlockType
{
    use FieldConstructor;

    public static function constructDefault(string $id, string $name): static
    {
        $instance = new static();
        $instance->fields = [
            'ID'       => $id,
            'SECTIONS' => 'Y',
            'SORT'     => 500,
            'LANG'     => [
                'ru' => ['NAME' => $name, 'SECTION_NAME' => 'Разделы', 'ELEMENT_NAME' => 'Элементы'],
                'en' => ['NAME' => $name, 'SECTION_NAME' => 'Sections', 'ELEMENT_NAME' => 'Elements'],
            ],
        ];
        return $instance;
    }

    public function setId(string $id): static
    {
        $this->fields['ID'] = $id;
        return $this;
    }

    public function setSections(string $value): static
    {
        $this->fields['SECTIONS'] = $value;
        return $this;
    }

    public function setSort(int $sort): static
    {
        $this->fields['SORT'] = $sort;
        return $this;
    }

    public function setLang(string $lang, string $name, string $sectionName = 'Разделы', string $elementName = 'Элементы'): static
    {
        $this->fields['LANG'][$lang] = [
            'NAME'         => $name,
            'SECTION_NAME' => $sectionName,
            'ELEMENT_NAME' => $elementName,
        ];
        return $this;
    }

    public function add(): int
    {
        $type = new \CIBlockType();
        $result = $type->Add($this->getFieldsWithDefault());
        if (!$result) {
            throw new MigrationException('Не удалось создать тип инфоблока: ' . $type->LAST_ERROR);
        }
        // CIBlockType uses string IDs ('catalog', 'news') — no integer ID exists
        return 0;
    }

    public function update(string $id): void
    {
        $type = new \CIBlockType();
        if (!$type->Update($id, $this->getFieldsWithDefault())) {
            throw new MigrationException("Не удалось обновить тип инфоблока '{$id}': " . $type->LAST_ERROR);
        }
    }

    public static function delete(string $id): void
    {
        if (!\CIBlockType::Delete($id)) {
            throw new MigrationException("Не удалось удалить тип инфоблока '{$id}'");
        }
    }
}
