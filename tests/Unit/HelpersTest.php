<?php

declare(strict_types=1);

namespace YunaWeb\Tests\BxMigrations\Unit;

use PHPUnit\Framework\TestCase;
use YunaWeb\BxMigrations\Exceptions\MigrationException;
use YunaWeb\BxMigrations\Helpers;

final class HelpersTest extends TestCase
{
    // studly()

    public function testStudlyBasic(): void
    {
        self::assertSame('AddCatalogProperty', Helpers::studly('add_catalog_property'));
    }

    public function testStudlyHyphens(): void
    {
        self::assertSame('AddCatalog', Helpers::studly('add-catalog'));
    }

    public function testStudlyMixed(): void
    {
        self::assertSame('AddCatalogProperty', Helpers::studly('add_catalog-property'));
    }

    public function testStudlySingleWord(): void
    {
        self::assertSame('Migration', Helpers::studly('migration'));
    }

    public function testStudlyWithNumbers(): void
    {
        self::assertSame('Add20260625', Helpers::studly('add_20260625'));
    }

    // getClassNameFromFile()

    public function testGetClassNameFromFile(): void
    {
        $file = '2026_06_25_143022_123456_add_catalog_property.php';
        $result = Helpers::getClassNameFromFile($file);
        self::assertSame('AddCatalogProperty20260625143022123456', $result);
    }

    public function testGetClassNameFromFileWithoutExtension(): void
    {
        $file = '2026_06_25_143022_123456_create_iblock';
        $result = Helpers::getClassNameFromFile($file);
        self::assertSame('CreateIblock20260625143022123456', $result);
    }

    public function testGetClassNameFromFileWithPath(): void
    {
        $file = '/var/www/migrations/2026_06_25_143022_123456_add_uf_field.php';
        $result = Helpers::getClassNameFromFile($file);
        self::assertSame('AddUfField20260625143022123456', $result);
    }

    // assertMigrationName()

    public function testAssertMigrationNameValid(): void
    {
        Helpers::assertMigrationName('add_catalog_property');
        Helpers::assertMigrationName('AddCatalogProperty');
        Helpers::assertMigrationName('migration123');
        Helpers::assertMigrationName('ABC');
        $this->addToAssertionCount(4);
    }

    public function testAssertMigrationNameRejectsSlash(): void
    {
        $this->expectException(MigrationException::class);
        Helpers::assertMigrationName('../../etc/passwd');
    }

    public function testAssertMigrationNameRejectsDot(): void
    {
        $this->expectException(MigrationException::class);
        Helpers::assertMigrationName('evil.file');
    }

    public function testAssertMigrationNameRejectsGlob(): void
    {
        $this->expectException(MigrationException::class);
        Helpers::assertMigrationName('*');
    }

    public function testAssertMigrationNameRejectsSpace(): void
    {
        $this->expectException(MigrationException::class);
        Helpers::assertMigrationName('add catalog');
    }

    public function testAssertMigrationNameRejectsEmpty(): void
    {
        $this->expectException(MigrationException::class);
        Helpers::assertMigrationName('');
    }
}
