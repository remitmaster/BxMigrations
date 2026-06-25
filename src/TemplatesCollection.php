<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations;

use YunaWeb\BxMigrations\Exceptions\MigrationException;

class TemplatesCollection
{
    /** @var array<string, string> */
    private array $templates = [];

    public function __construct(private string $dir)
    {
    }

    public function registerTemplate(string $name, string $path): void
    {
        $this->templates[$name] = $path;
    }

    public function registerBasicTemplates(): void
    {
        $basic = [
            'default'                     => 'default.template',
            'add_iblock'                  => 'add_iblock.template',
            'add_iblock_type'             => 'add_iblock_type.template',
            'add_iblock_element_property' => 'add_iblock_element_property.template',
            'add_iblock_section'          => 'add_iblock_section.template',
            'add_uf'                      => 'add_uf.template',
            'add_table'                   => 'add_table.template',
            'delete_table'                => 'delete_table.template',
            'query'                       => 'query.template',
        ];

        foreach ($basic as $name => $file) {
            $this->registerTemplate($name, $this->dir . '/' . $file);
        }
    }

    public function selectTemplate(string $name): string
    {
        if (!isset($this->templates[$name])) {
            throw new MigrationException("Шаблон '{$name}' не зарегистрирован");
        }
        return $this->templates[$name];
    }

    public function getTemplatePath(string $name): string
    {
        return $this->selectTemplate($name);
    }

    /** @return array<string, string> */
    public function getTemplates(): array
    {
        return $this->templates;
    }
}
