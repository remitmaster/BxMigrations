<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Wizard;

use Bitrix\Highloadblock\HighloadBlockTable;
use YunaWeb\BxMigrations\Tui\Screen\CheckboxScreen;
use YunaWeb\BxMigrations\Tui\Screen\ConfirmScreen;
use YunaWeb\BxMigrations\Tui\Screen\FormScreen;
use YunaWeb\BxMigrations\Tui\Screen\ListScreen;

final class PropertyWizard implements WizardInterface
{
    /** @var array<array{label: string, value: mixed}> */
    private array $iblocks = [];

    /** @var array<array{label: string, value: mixed}> */
    private array $hlTables = [];

    public function __construct()
    {
        $this->iblocks = $this->fetchIblocks();
        $this->hlTables = $this->fetchHlTables();
    }

    public function buildSteps(array $answers): array
    {
        $steps = [];

        $steps[] = new ListScreen('Выберите инфоблок (Шаг 1)', $this->iblocks);

        $iblockLabel = $this->findLabel($this->iblocks, $answers[0] ?? null);
        $steps[] = new FormScreen(
            'Код и название свойства (Шаг 2)',
            [
                ['name' => 'code', 'label' => 'Код свойства', 'placeholder' => 'PROPERTY_CODE'],
                ['name' => 'name', 'label' => 'Название', 'placeholder' => 'Название свойства'],
            ],
            $iblockLabel !== '' ? ["Инфоблок: {$iblockLabel}"] : []
        );

        $steps[] = new ListScreen('Тип свойства (Шаг 3)', [
            ['label' => 'Строка (S)', 'value' => 'S'],
            ['label' => 'Число (N)', 'value' => 'N'],
            ['label' => 'Файл (F)', 'value' => 'F'],
            ['label' => 'Список (L)', 'value' => 'L'],
            ['label' => 'Привязка к элементам (E)', 'value' => 'E'],
            ['label' => 'Привязка к разделам (G)', 'value' => 'G'],
            ['label' => 'Справочник HL (directory)', 'value' => 'directory'],
        ]);

        $type = $answers[2] ?? null;

        if ($type === 'L') {
            $steps[] = new FormScreen('Значения списка (Шаг 4)', [
                ['name' => 'values', 'label' => 'Значения (через запятую)', 'placeholder' => 'Значение 1, Значение 2'],
            ]);
        } elseif ($type === 'E' || $type === 'G') {
            $steps[] = new ListScreen('Инфоблок-источник (Шаг 4)', $this->iblocks);
        } elseif ($type === 'directory') {
            $steps[] = new ListScreen('Справочник (HL-блок) (Шаг 4)', $this->hlTables);
        }

        $flagsStep = in_array($type, ['L', 'E', 'G', 'directory'], true) ? 5 : 4;
        $steps[] = new CheckboxScreen(
            "Параметры свойства (Шаг {$flagsStep})",
            [
                ['label' => 'Множественное', 'key' => 'multiple', 'default' => false],
                ['label' => 'Обязательное', 'key' => 'required', 'default' => false],
            ],
            hasSortField: true
        );

        $steps[] = new ConfirmScreen(
            'Подтверждение',
            $this->buildSummary($answers),
        );

        return $steps;
    }

    public function buildMigrationData(array $answers): array
    {
        $type = $answers[2] ?? 'S';
        $hasConditionalStep = in_array($type, ['L', 'E', 'G', 'directory'], true);

        $conditionalValue = $hasConditionalStep ? ($answers[3] ?? null) : null;
        $flagsIndex = $hasConditionalStep ? 4 : 3;
        $flags = $answers[$flagsIndex] ?? [];

        return [
            'iblockId' => $answers[0] ?? 0,
            'code' => $answers[1]['code'] ?? '',
            'name' => $answers[1]['name'] ?? '',
            'type' => $type,
            'conditionalValue' => $conditionalValue,
            'multiple' => !empty($flags['multiple']) ? 'Y' : 'N',
            'required' => !empty($flags['required']) ? 'Y' : 'N',
            'sort' => (int) ($flags['sort'] ?? 500),
        ];
    }

    public function buildContent(string $className, array $data): string
    {
        $iblockId = (int) $data['iblockId'];
        $code = addslashes($data['code']);
        $name = addslashes($data['name']);
        $multiple = $data['multiple'];
        $required = $data['required'];
        $sort = (int) $data['sort'];

        $typeCall = $this->buildTypeCall($data['type'], $data['conditionalValue']);

        $upBody = <<<PHP
                    (new IBlockProperty())
                        ->setIblockId({$iblockId})
                        ->setCode('{$code}')
                        ->setName('{$name}')
                        {$typeCall}
                        ->setMultiple('{$multiple}')
                        ->setIsRequired('{$required}')
                        ->setSort({$sort})
                        ->add();
            PHP;

        $downBody = <<<PHP
                    IBlockProperty::delete(/* Укажите ID свойства */);
            PHP;

        return $this->wrapMigration($className, $upBody, $downBody, [
            'YunaWeb\BxMigrations\Constructors\IBlockProperty',
        ]);
    }

    public function getMigrationName(array $answers): string
    {
        $code = strtolower($answers[1]['code'] ?? 'property');
        return 'add_property_' . $code;
    }

    public function getTemplateName(): string
    {
        return 'add_iblock_element_property';
    }

    private function buildTypeCall(string $type, mixed $conditionalValue): string
    {
        return match ($type) {
            'S' => '->setPropertyTypeS()',
            'N' => '->setPropertyTypeN()',
            'F' => '->setPropertyTypeF()',
            'L' => '->setPropertyTypeL()',
            'E' => sprintf('->setPropertyTypeE(%d)', (int) $conditionalValue),
            'G' => sprintf('->setPropertyTypeG(%d)', (int) $conditionalValue),
            'directory' => sprintf("->setPropertyTypeHl('%s')", addslashes((string) $conditionalValue)),
            default => '->setPropertyTypeS()',
        };
    }

    private function buildSummary(array $answers): array
    {
        $summary = [];

        if (isset($answers[0])) {
            $summary['Инфоблок'] = $this->findLabel($this->iblocks, $answers[0]) ?: (string) $answers[0];
        }
        if (isset($answers[1])) {
            $summary['Код'] = $answers[1]['code'] ?? '';
            $summary['Название'] = $answers[1]['name'] ?? '';
        }
        if (isset($answers[2])) {
            $summary['Тип'] = $answers[2];
        }

        return $summary;
    }

    /** @param array<array{label: string, value: mixed}> $list */
    private function findLabel(array $list, mixed $value): string
    {
        foreach ($list as $item) {
            if ($item['value'] === $value) {
                return $item['label'];
            }
        }
        return '';
    }

    /** @return array<array{label: string, value: mixed}> */
    private function fetchIblocks(): array
    {
        $items = [];
        $result = \CIBlock::GetList([], ['ACTIVE' => 'Y'], false);
        while ($row = $result->Fetch()) {
            $label = ($row['NAME'] ?? '') . ' (' . ($row['CODE'] ?? $row['ID']) . ')';
            $items[] = ['label' => $label, 'value' => (int) $row['ID']];
        }
        return $items ?: [['label' => '(нет инфоблоков)', 'value' => 0]];
    }

    /** @return array<array{label: string, value: mixed}> */
    private function fetchHlTables(): array
    {
        $items = [];
        $result = HighloadBlockTable::getList(['select' => ['ID', 'NAME', 'TABLE_NAME']]);
        while ($row = $result->fetch()) {
            $label = ($row['NAME'] ?? '') . ' (' . ($row['TABLE_NAME'] ?? '') . ')';
            $items[] = ['label' => $label, 'value' => $row['TABLE_NAME']];
        }
        return $items ?: [['label' => '(нет HL-блоков)', 'value' => '']];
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
