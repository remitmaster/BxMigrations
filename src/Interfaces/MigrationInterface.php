<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Interfaces;

interface MigrationInterface
{
    public function up(): void;
    public function down(): void;
    public function useTransaction(bool $default = false): bool;
}
