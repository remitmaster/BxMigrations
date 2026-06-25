<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Wizard;

use YunaWeb\BxMigrations\Tui\Screen\CheckboxScreen;
use YunaWeb\BxMigrations\Tui\Screen\ConfirmScreen;
use YunaWeb\BxMigrations\Tui\Screen\FormScreen;
use YunaWeb\BxMigrations\Tui\Screen\ListScreen;

final class IBlockWizard implements WizardInterface
{
    /** @var array<array{label: string, value: mixed}> */
    private array $iblockTypes = [];

    public function __construct()
    {
        $this->iblockTypes = $this->fetchIblockTypes();
    }

    public function buildSteps(array $answers): array
    {
        $steps = [];

        $steps[] = new ListScreen('Тип инфоблока (Шаг 1)', $this->iblockTypes);

        $typeLabel = $this->findLabel($this->iblockTypes, $answers[0] ?? null);
        $steps[] = new FormScreen(
            'Код и название инфоблока (Шаг 2)',
            [
                ['name' => 'code', 'label' => 'Код', 'placeholder' => 'IBLOCK_CODE'],
                ['name' => 'name', 'label' => 'Название', 'placeholder' => 'Название инфоблока'],
            ],
            $typeLabel !== '' ? ["Тип: {$typeLabel}"] : []
        );

        $steps[] = new CheckboxScreen('Параметры инфоблока (Шаг 3)', [
            ['label' => 'Активен', 'key' => 'active', 'default' => true],
            ['label' => 'Индексировать элементы', 'key' => 'indexElement', 'default' => false],
            ['label' => 'Версионирование', 'key' => 'workflow', 'default' => false],
        ], hasSortField: true);

        $steps[] = new ConfirmScreen(
            'Подтверждение (Шаг 4)',
            $this->buildSummary($answers),
        );

        return $steps;
    }

    public function buildMigrationData(array $answers): array
    {
        $flags = $answers[2] ?? [];

        return [
            'iblockType' => $answers[0] ?? '',
            'code' => $answers[1]['code'] ?? '',
            'name' => $answers[1]['name'] ?? '',
            'active' => !empty($flags['active']) ? 'Y' : 'N',
            'indexElement' => !empty($flags['indexElement']) ? 'Y' : 'N',
            'workflow' => !empty($flags['workflow']) ? 'Y' : 'N',
            'sort' => (int) ($flags['sort'] ?? 500),
        ];
    }

    public function buildContent(string $className, array $data): string
    {
        $iblockType = addslashes((string) $data['iblockType']);
        $code = addslashes((string) $data['code']);
        $name = addslashes((string) $data['name']);
        $active = $data['active'];
        $indexElement = $data['indexElement'];
        $workflow = $data['workflow'];
        $sort = (int) $data['sort'];

        $upBody = <<<PHP
                    (new IBlock())
                        ->constructDefault('{$name}', '{$iblockType}')
                        ->setCode('{$code}')
                        ->setActive('{$active}')
                        ->setIndexElement('{$indexElement}')
                        ->setWorkflow('{$workflow}')
                        ->setSort({$sort})
                        ->add();
            PHP;

        $downBody = <<<PHP
                    \$this->deleteIblockByCode('{$code}');
            PHP;

        return $this->wrapMigration($className, $upBody, $downBody, [
            'YunaWeb\BxMigrations\Constructors\IBlock',
        ]);
    }

    public function getMigrationName(array $answers): string
    {
        $code = strtolower($answers[1]['code'] ?? 'iblock');
        return 'add_iblock_' . $code;
    }

    public function getTemplateName(): string
    {
        return 'add_iblock';
    }

    private function buildSummary(array $answers): array
    {
        $summary = [];

        if (isset($answers[0])) {
            $summary['Тип'] = $this->findLabel($this->iblockTypes, $answers[0]) ?: (string) $answers[0];
        }
        if (isset($answers[1])) {
            $summary['Код'] = $answers[1]['code'] ?? '';
            $summary['Название'] = $answers[1]['name'] ?? '';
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
    private function fetchIblockTypes(): array
    {
        $items = [];
        $result = \CIBlockType::GetList(['SORT' => 'ASC'], []);
        while ($row = $result->Fetch()) {
            $label = ($row['LANG']['ru']['NAME'] ?? $row['ID']);
            $items[] = ['label' => $label . ' (' . $row['ID'] . ')', 'value' => $row['ID']];
        }
        return $items ?: [['label' => 'content', 'value' => 'content']];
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
