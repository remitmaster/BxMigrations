<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

use YunaWeb\BxMigrations\Exceptions\MigrationException;

final class IBlock
{
    use FieldConstructor;

    public static function constructDefault(string $name, string $iblockType): static
    {
        $instance = new static();
        $instance->fields = [
            'NAME'           => $name,
            'IBLOCK_TYPE_ID' => $iblockType,
            'ACTIVE'         => 'Y',
            'SORT'           => 500,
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

    public function setSiteId(string|array $siteId): static
    {
        $this->fields['SITE_ID'] = (array) $siteId;
        return $this;
    }

    public function setXmlId(string $xmlId): static
    {
        $this->fields['XML_ID'] = $xmlId;
        return $this;
    }

    public function setIblockTypeId(string $typeId): static
    {
        $this->fields['IBLOCK_TYPE_ID'] = $typeId;
        return $this;
    }

    public function setListPageUrl(string $url): static
    {
        $this->fields['LIST_PAGE_URL'] = $url;
        return $this;
    }

    public function setSectionPageUrl(string $url): static
    {
        $this->fields['SECTION_PAGE_URL'] = $url;
        return $this;
    }

    public function setDetailPageUrl(string $url): static
    {
        $this->fields['DETAIL_PAGE_URL'] = $url;
        return $this;
    }

    public function setCanonicalPageUrl(string $url): static
    {
        $this->fields['CANONICAL_PAGE_URL'] = $url;
        return $this;
    }

    public function setPicture(mixed $picture): static
    {
        $this->fields['PICTURE'] = $picture;
        return $this;
    }

    public function setDescription(string $description): static
    {
        $this->fields['DESCRIPTION'] = $description;
        return $this;
    }

    public function setDescriptionType(string $type): static
    {
        $this->fields['DESCRIPTION_TYPE'] = $type;
        return $this;
    }

    public function setIndexElement(string $value): static
    {
        $this->fields['INDEX_ELEMENT'] = $value;
        return $this;
    }

    public function setIndexSection(string $value): static
    {
        $this->fields['INDEX_SECTION'] = $value;
        return $this;
    }

    public function setWorkflow(string $value): static
    {
        $this->fields['WORKFLOW'] = $value;
        return $this;
    }

    public function setBizProc(string $value): static
    {
        $this->fields['BIZPROC'] = $value;
        return $this;
    }

    public function setRightsMode(string $mode): static
    {
        $this->fields['RIGHTS_MODE'] = $mode;
        return $this;
    }

    public function setSectionChooser(string $value): static
    {
        $this->fields['SECTION_CHOOSER'] = $value;
        return $this;
    }

    public function setListMode(string $mode): static
    {
        $this->fields['LIST_MODE'] = $mode;
        return $this;
    }

    public function setVersion(int $version): static
    {
        $this->fields['VERSION'] = $version;
        return $this;
    }

    public function setGroupId(array $groupId): static
    {
        $this->fields['GROUP_ID'] = $groupId;
        return $this;
    }

    public function setSocnetGroupId(int $id): static
    {
        $this->fields['SOCNET_GROUP_ID'] = $id;
        return $this;
    }

    public function setEditFileBefore(string $file): static
    {
        $this->fields['EDIT_FILE_BEFORE'] = $file;
        return $this;
    }

    public function setEditFileAfter(string $file): static
    {
        $this->fields['EDIT_FILE_AFTER'] = $file;
        return $this;
    }

    public function setSectionProperty(string $value): static
    {
        $this->fields['SECTION_PROPERTY'] = $value;
        return $this;
    }

    public function setPropertyIndex(string $value): static
    {
        $this->fields['PROPERTY_INDEX'] = $value;
        return $this;
    }

    public function setRssActive(string $value): static
    {
        $this->fields['RSS_ACTIVE'] = $value;
        return $this;
    }

    public function setRssTtl(int $ttl): static
    {
        $this->fields['RSS_TTL'] = $ttl;
        return $this;
    }

    public function setRssFileActive(string $value): static
    {
        $this->fields['RSS_FILE_ACTIVE'] = $value;
        return $this;
    }

    public function setRssFileLimit(int $limit): static
    {
        $this->fields['RSS_FILE_LIMIT'] = $limit;
        return $this;
    }

    public function setRssFileDays(int $days): static
    {
        $this->fields['RSS_FILE_DAYS'] = $days;
        return $this;
    }

    public function setRssYandexActive(string $value): static
    {
        $this->fields['RSS_YANDEX_ACTIVE'] = $value;
        return $this;
    }

    // UI надписи
    public function setMessSectionName(string $value): static
    {
        $this->fields['SECTION_NAME'] = $value;
        return $this;
    }

    public function setMessSectionNameMany(string $value): static
    {
        $this->fields['SECTION_NAME_MANY'] = $value;
        return $this;
    }

    public function setMessElementName(string $value): static
    {
        $this->fields['ELEMENT_NAME'] = $value;
        return $this;
    }

    public function setMessElementNameMany(string $value): static
    {
        $this->fields['ELEMENT_NAME_MANY'] = $value;
        return $this;
    }

    public function add(): int
    {
        $iblock = new \CIBlock();
        $id = $iblock->Add($this->getFieldsWithDefault());
        if (!$id) {
            throw new MigrationException('Не удалось создать инфоблок: ' . $iblock->LAST_ERROR);
        }
        return (int) $id;
    }

    public function update(int $id): void
    {
        $iblock = new \CIBlock();
        if (!$iblock->Update($id, $this->getFieldsWithDefault())) {
            throw new MigrationException("Не удалось обновить инфоблок #{$id}: " . $iblock->LAST_ERROR);
        }
    }

    public static function delete(int $id): void
    {
        if (!\CIBlock::Delete($id)) {
            throw new MigrationException("Не удалось удалить инфоблок #{$id}");
        }
    }
}
