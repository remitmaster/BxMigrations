<?php

declare(strict_types=1);

namespace YunaWeb\Tests\BxMigrations\Unit;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use YunaWeb\BxMigrations\Exceptions\MigrationException;
use YunaWeb\BxMigrations\Interfaces\DatabaseStorageInterface;
use YunaWeb\BxMigrations\Interfaces\FileStorageInterface;
use YunaWeb\BxMigrations\Migrator;
use YunaWeb\BxMigrations\TemplatesCollection;

final class MigratorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private DatabaseStorageInterface $db;
    private FileStorageInterface $files;
    private TemplatesCollection $templates;
    private Migrator $migrator;

    protected function setUp(): void
    {
        $this->db = Mockery::mock(DatabaseStorageInterface::class);
        $this->files = Mockery::mock(FileStorageInterface::class);
        $this->templates = Mockery::mock(TemplatesCollection::class);

        $this->migrator = new Migrator(
            config: ['dir' => '/migrations', 'use_transaction' => false],
            dbStorage: $this->db,
            fileStorage: $this->files,
            templates: $this->templates,
        );
    }

    // install()

    public function testInstallCreatesTableIfNotExists(): void
    {
        $this->db->shouldReceive('checkMigrationTableExistence')->once()->andReturn(false);
        $this->db->shouldReceive('createMigrationTable')->once();

        self::assertTrue($this->migrator->install());
    }

    public function testInstallReturnsFalseIfTableExists(): void
    {
        $this->db->shouldReceive('checkMigrationTableExistence')->once()->andReturn(true);

        self::assertFalse($this->migrator->install());
    }

    // createMigration()

    public function testCreateMigrationRejectsInvalidName(): void
    {
        $this->expectException(MigrationException::class);
        $this->migrator->createMigration('../../evil/path');
    }

    public function testCreateMigrationRejectsGlobChars(): void
    {
        $this->expectException(MigrationException::class);
        $this->migrator->createMigration('add_*_migration');
    }

    public function testCreateMigrationRejectsInvalidSubDir(): void
    {
        $this->expectException(MigrationException::class);

        $this->templates->shouldReceive('selectTemplate')->andReturn('/templates/default.template');
        $this->files->shouldReceive('getContent')->andReturn('<?php class {{className}} {}');

        $this->migrator->createMigration('add_iblock', subDir: '../../etc');
    }

    public function testCreateMigrationWritesFile(): void
    {
        $this->templates->shouldReceive('selectTemplate')->once()->with('default')->andReturn('/t/default.template');
        $this->files->shouldReceive('getContent')->once()->andReturn('<?php class {{className}} {}');
        $this->files->shouldReceive('exists')->once()->andReturn(false);
        $this->files->shouldReceive('createDirIfItDoesNotExist')->once()->with('/migrations');
        $this->files->shouldReceive('putContent')->once()->withArgs(function (string $path, string $content): bool {
            return str_starts_with(basename($path), '2026') && str_ends_with($path, '_add_iblock.php');
        });

        $fileName = $this->migrator->createMigration('add_iblock');
        self::assertStringEndsWith('_add_iblock.php', $fileName);
    }

    public function testCreateMigrationWithSubDir(): void
    {
        $this->templates->shouldReceive('selectTemplate')->once()->andReturn('/t/default.template');
        $this->files->shouldReceive('getContent')->once()->andReturn('<?php class {{className}} {}');
        $this->files->shouldReceive('exists')->once()->andReturn(false);
        $this->files->shouldReceive('createDirIfItDoesNotExist')->once()->with('/migrations/catalog');
        $this->files->shouldReceive('putContent')->once()->withArgs(function (string $path): bool {
            return str_contains($path, '/catalog/');
        });

        $this->migrator->createMigration('add_section', subDir: 'catalog');
    }

    // getMigrationsToRun()

    public function testGetMigrationsToRunReturnsOnlyPending(): void
    {
        $this->files->shouldReceive('getMigrationFiles')->andReturn([
            '/migrations/2026_01_01_000000_111111_add_iblock.php',
            '/migrations/2026_01_02_000000_111111_add_section.php',
            '/migrations/2026_01_03_000000_111111_add_property.php',
        ]);
        $this->db->shouldReceive('getRanMigrations')->andReturn([
            '2026_01_01_000000_111111_add_iblock',
        ]);

        $result = $this->migrator->getMigrationsToRun();

        self::assertSame([
            '2026_01_02_000000_111111_add_section',
            '2026_01_03_000000_111111_add_property',
        ], $result);
    }

    public function testGetMigrationsToRunReturnsEmptyWhenAllRan(): void
    {
        $this->files->shouldReceive('getMigrationFiles')->andReturn([
            '/migrations/2026_01_01_000000_111111_add_iblock.php',
        ]);
        $this->db->shouldReceive('getRanMigrations')->andReturn([
            '2026_01_01_000000_111111_add_iblock',
        ]);

        self::assertSame([], $this->migrator->getMigrationsToRun());
    }

    public function testGetAllMigrationsSortsByBasename(): void
    {
        $this->files->shouldReceive('getMigrationFiles')->andReturn([
            '/migrations/2026_01_03_000000_111111_c.php',
            '/migrations/2026_01_01_000000_111111_a.php',
            '/migrations/2026_01_02_000000_111111_b.php',
        ]);

        $result = $this->migrator->getAllMigrations();

        self::assertSame([
            '2026_01_01_000000_111111_a',
            '2026_01_02_000000_111111_b',
            '2026_01_03_000000_111111_c',
        ], $result);
    }

    // logSuccessfulMigration() / removeSuccessfulMigrationFromLog()

    public function testLogSuccessfulMigration(): void
    {
        $this->db->shouldReceive('logSuccessfulMigration')->once()->with('2026_01_01_000000_111111_add_iblock');
        $this->migrator->logSuccessfulMigration('2026_01_01_000000_111111_add_iblock');
    }

    public function testRemoveSuccessfulMigrationFromLog(): void
    {
        $this->db->shouldReceive('removeSuccessfulMigrationFromLog')->once()->with('migration_name');
        $this->migrator->removeSuccessfulMigrationFromLog('migration_name');
    }
}
