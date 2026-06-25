<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Interfaces;

interface DatabaseStorageInterface
{
    public function checkMigrationTableExistence(): bool;
    public function createMigrationTable(): void;
    /** @return string[] */
    public function getRanMigrations(): array;
    public function logSuccessfulMigration(string $name): void;
    public function removeSuccessfulMigrationFromLog(string $name): void;
    public function startTransaction(): void;
    public function commitTransaction(): void;
    public function rollbackTransaction(): void;
}
