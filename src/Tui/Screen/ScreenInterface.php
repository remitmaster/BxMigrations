<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Tui\Screen;

use PhpTui\Tui\Text\Line;

interface ScreenInterface
{
    /** @return Line[] */
    public function getLines(): array;

    public function handleKey(object $event): void;

    public function isComplete(): bool;

    public function getResult(): mixed;

    public function getTitle(): string;
}
