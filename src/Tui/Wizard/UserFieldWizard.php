<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Wizard;

use YunaWeb\BxMigrations\Tui\Screen\ConfirmScreen;
use YunaWeb\BxMigrations\Tui\Screen\FormScreen;
use YunaWeb\BxMigrations\Tui\Screen\ListScreen;

final class UserFieldWizard implements WizardInterface
{
    private const ENTITIES = [
        ['label' => 'Пользователи (USER)', 'value' => 'USER'],
        ['label' => 'Элементы инфоблока (ввести ID)', 'value' => 'IBLOCK_ELEMENT'],
        ['label' => 'Разделы инфоблока (ввести ID)', 'value' => 'IBLOCK_SECTION'],
        ['label' => 'HL-блок (ввести ID)', 'value' => 'HLBLOCK'],
    ];

    private const USER_TYPES = [
        ['label' => 'Строка', 'value' => 'string'],
        ['label' => 'Целое число', 'value' => 'integer'],
        ['label' => 'Дробное число', 'value' => 'double'],
        ['label' => 'Дата/Время', 'value' => 'datetime'],
        ['label' => 'Файл', 'value' => 'file'],
        ['label' => 'Да/Нет (checkbox)', 'value' => 'boolean'],
        ['label' => 'Привязка к HL-блоку (directory)', 'value' => 'directory'],
        ['label' => 'Привязка к разделу инфоблока', 'value' => 'iblock_section'],
        ['label' => 'Привязка к элементу инфоблока', 'value' => 'iblock_element'],
    ];

    public function buildSteps(array $answers): array
    {
        $steps = [];

        $steps[] = new ListScreen('Сущность (Шаг 1)', self::ENTITIES);

        $entity = $answers[0] ?? '';
        $needsId = in_array($entity, ['IBLOCK_ELEMENT', 'IBLOCK_SECTION', 'HLBLOCK'], true);
        $entityContext = $needsId ? [] : [];
        if ($entity !== '') {
            $entityLabel = $this->findLabel(self::ENTITIES, $entity);
            $entityContext = ["Сущность: {$entityLabel}"];
        }

        if ($needsId) {
            $steps[] = new FormScreen('Уточните сущность (Шаг 1б)', [
                ['name' => 'entity_id', 'label' => 'ID (например: 3 для IBLOCK_3_SECTION)', 'placeholder' => '1'],
            ], $entityContext);
        }

        $formStep = $needsId ? 3 : 2;
        $steps[] = new FormScreen("Имя и метка поля (Шаг {$formStep})", [
            ['name' => 'field_name', 'label' => 'Код поля (UF_)', 'placeholder' => 'UF_MY_FIELD'],
            ['name' => 'label_ru', 'label' => 'Метка (RU)', 'placeholder' => 'Моё поле'],
        ], $entityContext);

        $typeStep = $formStep + 1;
        $steps[] = new ListScreen("Тип поля (Шаг {$typeStep})", self::USER_TYPES);

        $steps[] = new ConfirmScreen('Подтверждение', $this->buildSummary($answers, $needsId));

        return $steps;
    }

    public function buildMigrationData(array $answers): array
    {
        $entity = $answers[0] ?? 'USER';
        $needsId = in_array($entity, ['IBLOCK_ELEMENT', 'IBLOCK_SECTION', 'HLBLOCK'], true);

        if ($needsId) {
            $entityId = $answers[1]['entity_id'] ?? '1';
            $entityStr = match ($entity) {
                'IBLOCK_ELEMENT' => "IBLOCK_{$entityId}_ELEMENT",
                'IBLOCK_SECTION' => "IBLOCK_{$entityId}_SECTION",
                default => "HLBLOCK_{$entityId}",
            };
            $formIdx = 2;
            $typeIdx = 3;
        } else {
            $entityStr = $entity;
            $formIdx = 1;
            $typeIdx = 2;
        }

        return [
            'entity' => $entityStr,
            'fieldName' => $answers[$formIdx]['field_name'] ?? '',
            'labelRu' => $answers[$formIdx]['label_ru'] ?? '',
            'userType' => $answers[$typeIdx] ?? 'string',
        ];
    }

    public function buildContent(string $className, array $data): string
    {
        $entity = addslashes((string) $data['entity']);
        $fieldName = addslashes((string) $data['fieldName']);
        $labelRu = addslashes((string) $data['labelRu']);
        $userType = $data['userType'];

        $typeCall = match ($userType) {
            'directory' => "->setUserTypeHL('TABLE_NAME', 'UF_ID')",
            'iblock_section' => '->setUserTypeIBlockSection(0)',
            'iblock_element' => '->setUserTypeIBlockElement(0)',
            default => "->setUserType('{$userType}')",
        };

        $upBody = <<<PHP
                    (new UserField())
                        ->setEntityId('{$entity}')
                        ->setFieldName('{$fieldName}')
                        {$typeCall}
                        ->setLangRu('{$labelRu}', formLabel: '{$labelRu}')
                        ->setMultiple('N')
                        ->setMandatory('N')
                        ->add();
            PHP;

        $downBody = <<<PHP
                    UserField::delete(\$this->getUFIdByCode('{$entity}', '{$fieldName}'));
            PHP;

        return $this->wrapMigration($className, $upBody, $downBody, [
            'YunaWeb\BxMigrations\Constructors\UserField',
        ]);
    }

    public function getMigrationName(array $answers): string
    {
        $entity = $answers[0] ?? 'user';
        $needsId = in_array($entity, ['IBLOCK_ELEMENT', 'IBLOCK_SECTION', 'HLBLOCK'], true);
        $formIdx = $needsId ? 2 : 1;
        $code = strtolower($answers[$formIdx]['field_name'] ?? 'uf_field');
        return 'add_uf_' . $code;
    }

    public function getTemplateName(): string
    {
        return 'add_uf';
    }

    private function buildSummary(array $answers, bool $needsId): array
    {
        $summary = [];
        if (isset($answers[0])) {
            $summary['Сущность'] = $this->findLabel(self::ENTITIES, $answers[0]) ?: $answers[0];
        }
        if ($needsId && isset($answers[1])) {
            $summary['ID'] = $answers[1]['entity_id'] ?? '';
        }
        $formIdx = $needsId ? 2 : 1;
        if (isset($answers[$formIdx])) {
            $summary['Поле'] = $answers[$formIdx]['field_name'] ?? '';
            $summary['Метка'] = $answers[$formIdx]['label_ru'] ?? '';
        }
        $typeIdx = $formIdx + 1;
        if (isset($answers[$typeIdx])) {
            $summary['Тип'] = $this->findLabel(self::USER_TYPES, $answers[$typeIdx]) ?: $answers[$typeIdx];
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
