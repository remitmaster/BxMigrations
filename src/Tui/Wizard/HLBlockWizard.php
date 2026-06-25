<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Wizard;

use YunaWeb\BxMigrations\Tui\Screen\ConfirmScreen;
use YunaWeb\BxMigrations\Tui\Screen\FormScreen;

final class HLBlockWizard implements WizardInterface
{
    public function buildSteps(array $answers): array
    {
        $steps = [];

        $steps[] = new FormScreen('Имя и таблица HL-блока (Шаг 1)', [
            ['name' => 'name', 'label' => 'Имя (CamelCase)', 'placeholder' => 'MyDictionary'],
            ['name' => 'table_name', 'label' => 'Таблица (b_hl_*)', 'placeholder' => 'b_hl_my_dictionary'],
        ]);

        $hlName = $answers[0]['name'] ?? '';
        $steps[] = new FormScreen(
            'Локализация (Шаг 2)',
            [
                ['name' => 'lang_ru', 'label' => 'Название (RU)', 'placeholder' => 'Мой справочник'],
                ['name' => 'lang_en', 'label' => 'Название (EN)', 'placeholder' => 'My dictionary'],
            ],
            $hlName !== '' ? ["HL-блок: {$hlName}"] : []
        );

        $steps[] = new ConfirmScreen(
            'Подтверждение (Шаг 3)',
            $this->buildSummary($answers),
        );

        return $steps;
    }

    public function buildMigrationData(array $answers): array
    {
        return [
            'name' => $answers[0]['name'] ?? '',
            'tableName' => $answers[0]['table_name'] ?? '',
            'langRu' => $answers[1]['lang_ru'] ?? '',
            'langEn' => $answers[1]['lang_en'] ?? '',
        ];
    }

    public function buildContent(string $className, array $data): string
    {
        $name = addslashes((string) $data['name']);
        $tableName = addslashes((string) $data['tableName']);
        $langRu = addslashes((string) $data['langRu']);
        $langEn = addslashes((string) $data['langEn']);

        $upBody = <<<PHP
                    (new HighloadBlock())
                        ->setName('{$name}')
                        ->setTableName('{$tableName}')
                        ->setLang('ru', '{$langRu}')
                        ->setLang('en', '{$langEn}')
                        ->add();
            PHP;

        $downBody = <<<PHP
                    HighloadBlock::deleteByTableName('{$tableName}');
            PHP;

        return $this->wrapMigration($className, $upBody, $downBody, [
            'YunaWeb\BxMigrations\Constructors\HighloadBlock',
        ]);
    }

    public function getMigrationName(array $answers): string
    {
        $tableName = strtolower($answers[0]['table_name'] ?? 'hlblock');
        return 'add_hlblock_' . $tableName;
    }

    public function getTemplateName(): string
    {
        return 'add_table';
    }

    private function buildSummary(array $answers): array
    {
        $summary = [];
        if (isset($answers[0])) {
            $summary['Имя'] = $answers[0]['name'] ?? '';
            $summary['Таблица'] = $answers[0]['table_name'] ?? '';
        }
        if (isset($answers[1])) {
            $summary['RU'] = $answers[1]['lang_ru'] ?? '';
            $summary['EN'] = $answers[1]['lang_en'] ?? '';
        }
        return $summary;
    }

    private function wrapMigration(string $className, string $upBody, string $downBody, array $uses = []): string
    {
        $useStatements = implode("\n", array_map(fn ($u) => "use {$u};", $uses));
        if ($useStatements !== '') {
            $useStatements .= "\n";
        }

        return <<<PHP
            <?php

            declare(strict_types=1);

            {$useStatements}
            use YunaWeb\BxMigrations\BaseMigrations\BitrixMigration;

            class {$className} extends BitrixMigration
            {
                public function up(): void
                {
            {$upBody}
                }

                public function down(): void
                {
            {$downBody}
                }
            }
            PHP;
    }
}
