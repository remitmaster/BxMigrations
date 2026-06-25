<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Wizard;

use YunaWeb\BxMigrations\Tui\Screen\ScreenInterface;

interface WizardInterface
{
    /** @return ScreenInterface[] */
    public function buildSteps(array $answers): array;

    public function buildMigrationData(array $answers): array;

    public function buildContent(string $className, array $data): string;

    public function getMigrationName(array $answers): string;

    public function getTemplateName(): string;
}
