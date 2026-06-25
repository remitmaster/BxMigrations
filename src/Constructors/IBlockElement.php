<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use YunaWeb\BxMigrations\Exceptions\MigrationException;

final class IBlockElement
{
    use FieldConstructor;

    private array $properties = [];

    public static function constructDefault(string $name, int $iblockId): static
    {
        $instance = new static();
        $instance->fields = [
            'NAME'      => $name,
            'IBLOCK_ID' => $iblockId,
            'ACTIVE'    => 'Y',
            'SORT'      => 500,
        ];
        return $instance;
    }

    public function setName(string $name): static
    {
        $this->fields['NAME'] = $name;
        return $this;
    }

    public function setCode(string $code): static
    {
        $this->fields['CODE'] = $code;
        return $this;
    }

    public function setIblockId(int $iblockId): static
    {
        $this->fields['IBLOCK_ID'] = $iblockId;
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

    public function setPreviewText(string $text, string $type = 'text'): static
    {
        $this->fields['PREVIEW_TEXT'] = $text;
        $this->fields['PREVIEW_TEXT_TYPE'] = $type;
        return $this;
    }

    public function setDetailText(string $text, string $type = 'text'): static
    {
        $this->fields['DETAIL_TEXT'] = $text;
        $this->fields['DETAIL_TEXT_TYPE'] = $type;
        return $this;
    }

    public function setPreviewPicture(mixed $picture): static
    {
        $this->fields['PREVIEW_PICTURE'] = $picture;
        return $this;
    }

    public function setDetailPicture(mixed $picture): static
    {
        $this->fields['DETAIL_PICTURE'] = $picture;
        return $this;
    }

    public function setSectionId(int|array|null $sectionId): static
    {
        $this->fields['IBLOCK_SECTION_ID'] = $sectionId;
        return $this;
    }

    public function setXmlId(string $xmlId): static
    {
        $this->fields['XML_ID'] = $xmlId;
        return $this;
    }

    public function setDateActiveFrom(string $date): static
    {
        $this->fields['DATE_ACTIVE_FROM'] = $date;
        return $this;
    }

    public function setDateActiveTo(string $date): static
    {
        $this->fields['DATE_ACTIVE_TO'] = $date;
        return $this;
    }

    public function setProperty(string $code, mixed $value): static
    {
        $this->properties[$code] = $value;
        return $this;
    }

    public function setProperties(array $properties): static
    {
        $this->properties = array_merge($this->properties, $properties);
        return $this;
    }

    public function add(): int
    {
        $fields = $this->getFieldsWithDefault();
        if (!empty($this->properties)) {
            $fields['PROPERTY_VALUES'] = $this->properties;
        }

        $element = new \CIBlockElement();
        $id = $element->Add($fields);
        if (!$id) {
            throw new MigrationException('Не удалось создать элемент ИБ: ' . $element->LAST_ERROR);
        }
        return (int) $id;
    }

    public function update(int $id): void
    {
        $element = new \CIBlockElement();
        $fields = $this->getFieldsWithDefault();
        if (!$element->Update($id, $fields)) {
            throw new MigrationException("Не удалось обновить элемент ИБ #{$id}: " . $element->LAST_ERROR);
        }

        if (!empty($this->properties)) {
            \CIBlockElement::SetPropertyValues(
                $id,
                $fields['IBLOCK_ID'] ?? 0,
                $this->properties
            );
        }
    }

    public static function delete(int $id): void
    {
        if (!\CIBlockElement::Delete($id)) {
            throw new MigrationException("Не удалось удалить элемент ИБ #{$id}");
        }
    }
}
