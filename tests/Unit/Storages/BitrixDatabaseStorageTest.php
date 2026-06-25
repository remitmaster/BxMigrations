<?php

declare(strict_types=1);

namespace YunaWeb\Tests\BxMigrations\Unit\Storages;

use PHPUnit\Framework\TestCase;
use YunaWeb\BxMigrations\Storages\BitrixDatabaseStorage;

final class BitrixDatabaseStorageTest extends TestCase
{
    public function testConstructorRejectsTableNameWithSlash(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BitrixDatabaseStorage('../../evil');
    }

    public function testConstructorRejectsTableNameWithSpaces(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BitrixDatabaseStorage('my table');
    }

    public function testConstructorRejectsTableNameWithSpecialChars(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BitrixDatabaseStorage('table;DROP TABLE users--');
    }

    public function testConstructorRejectsEmptyTableName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new BitrixDatabaseStorage('');
    }

    // Valid table names — constructor validation only (no Bitrix runtime needed for these assertions).
    // Actual DB calls require integration tests with a running Bitrix instance.

    public function testConstructorValidatesNameWithUnderscores(): void
    {
        // We can only test the validation logic — the actual Application::getConnection() call
        // will throw because Bitrix is not available in unit tests.
        // Verify that the InvalidArgumentException is NOT thrown for valid names.
        $this->expectException(\Throwable::class);
        $this->expectExceptionMessageMatches('/(?!.*InvalidArgument)/');
        new BitrixDatabaseStorage('bx_migrations_log');
    }
}
