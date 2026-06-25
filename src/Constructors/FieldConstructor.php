<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

trait FieldConstructor
{
    protected array $fields = [];
    protected static array $defaultFields = [];

    public static function setDefaultFields(array $fields): void
    {
        static::$defaultFields = $fields;
    }

    protected function getFieldsWithDefault(): array
    {
        return array_merge(static::$defaultFields, $this->fields);
    }
}
