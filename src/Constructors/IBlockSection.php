<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use YunaWeb\BxMigrations\Exceptions\MigrationException;

final class IBlockSection
{
    use FieldConstructor;

    public static function constructDefault(string $name, int $iblockId): static
    {
        $instance = new static();
        $instance->fields = [
            'NAME'      => $name,
            'IBLOCK_ID' => $iblockId,
            'ACTIVE'    => 'Y',
            'SORT'      => 100,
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

    public function setDescription(string $description): static
    {
        $this->fields['DESCRIPTION'] = $description;
        return $this;
    }

    public function setDetailPageUrl(string $url): static
    {
        $this->fields['DETAIL_PAGE_URL'] = $url;
        return $this;
    }

    public function setPicture(mixed $picture): static
    {
        $this->fields['PICTURE'] = $picture;
        return $this;
    }

    public function setDepthLevel(int $level): static
    {
        $this->fields['DEPTH_LEVEL'] = $level;
        return $this;
    }

    public function setSearchable(string $value): static
    {
        $this->fields['SEARCHABLE_CONTENT'] = $value;
        return $this;
    }

    public function setSectionId(int $sectionId): static
    {
        $this->fields['IBLOCK_SECTION_ID'] = $sectionId;
        return $this;
    }

    public function setXmlId(string $xmlId): static
    {
        $this->fields['XML_ID'] = $xmlId;
        return $this;
    }

    public function add(): int
    {
        $section = new \CIBlockSection();
        $id = $section->Add($this->getFieldsWithDefault());
        if (!$id) {
            throw new MigrationException('Не удалось создать раздел ИБ: ' . $section->LAST_ERROR);
        }
        return (int) $id;
    }

    public function update(int $id): void
    {
        $section = new \CIBlockSection();
        if (!$section->Update($id, $this->getFieldsWithDefault())) {
            throw new MigrationException("Не удалось обновить раздел ИБ #{$id}: " . $section->LAST_ERROR);
        }
    }

    public static function delete(int $id): void
    {
        if (!\CIBlockSection::Delete($id)) {
            throw new MigrationException("Не удалось удалить раздел ИБ #{$id}");
        }
    }
}
