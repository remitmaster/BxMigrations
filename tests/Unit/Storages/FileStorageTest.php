<?php

declare(strict_types=1);

namespace YunaWeb\Tests\BxMigrations\Unit\Storages;

use PHPUnit\Framework\TestCase;
use YunaWeb\BxMigrations\Storages\FileStorage;

final class FileStorageTest extends TestCase
{
    private FileStorage $storage;
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->storage = new FileStorage();
        $this->tmpDir = sys_get_temp_dir() . '/bx_migrations_test_' . uniqid();
        mkdir($this->tmpDir, 0o755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tmpDir);
    }

    public function testPutAndGetContent(): void
    {
        $path = $this->tmpDir . '/test.txt';
        $this->storage->putContent($path, 'hello world');
        self::assertSame('hello world', $this->storage->getContent($path));
    }

    public function testGetContentThrowsOnMissingFile(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->storage->getContent($this->tmpDir . '/nonexistent.txt');
    }

    public function testPutContentThrowsOnUnwritablePath(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->storage->putContent('/nonexistent_dir_xyz/file.txt', 'content');
    }

    public function testExistsReturnsTrueForFile(): void
    {
        $path = $this->tmpDir . '/exists.txt';
        file_put_contents($path, '');
        self::assertTrue($this->storage->exists($path));
    }

    public function testExistsReturnsFalseForMissing(): void
    {
        self::assertFalse($this->storage->exists($this->tmpDir . '/missing.txt'));
    }

    public function testDeleteRemovesFile(): void
    {
        $path = $this->tmpDir . '/del.txt';
        file_put_contents($path, '');
        $this->storage->delete($path);
        self::assertFalse(file_exists($path));
    }

    public function testMoveRenamesFile(): void
    {
        $from = $this->tmpDir . '/from.txt';
        $to = $this->tmpDir . '/to.txt';
        file_put_contents($from, 'content');
        $this->storage->move($from, $to);
        self::assertFalse(file_exists($from));
        self::assertSame('content', file_get_contents($to));
    }

    public function testCreateDirIfItDoesNotExist(): void
    {
        $dir = $this->tmpDir . '/subdir/nested';
        $this->storage->createDirIfItDoesNotExist($dir);
        self::assertTrue(is_dir($dir));
    }

    public function testCreateDirIdempotent(): void
    {
        $dir = $this->tmpDir . '/idempotent';
        $this->storage->createDirIfItDoesNotExist($dir);
        $this->storage->createDirIfItDoesNotExist($dir);
        self::assertTrue(is_dir($dir));
    }

    public function testGetMigrationFilesEmpty(): void
    {
        self::assertSame([], $this->storage->getMigrationFiles($this->tmpDir));
    }

    public function testGetMigrationFilesFindsPhpFiles(): void
    {
        file_put_contents($this->tmpDir . '/migration_a.php', '');
        file_put_contents($this->tmpDir . '/migration_b.php', '');
        file_put_contents($this->tmpDir . '/readme.txt', '');

        $files = $this->storage->getMigrationFiles($this->tmpDir);
        self::assertCount(2, $files);
        foreach ($files as $f) {
            self::assertStringEndsWith('.php', $f);
        }
    }

    public function testGetMigrationFilesRecursive(): void
    {
        mkdir($this->tmpDir . '/sub', 0o755);
        file_put_contents($this->tmpDir . '/root.php', '');
        file_put_contents($this->tmpDir . '/sub/nested.php', '');

        $files = $this->storage->getMigrationFiles($this->tmpDir);
        self::assertCount(2, $files);
    }

    public function testGetMigrationFilesReturnsEmptyForMissingDir(): void
    {
        self::assertSame([], $this->storage->getMigrationFiles('/nonexistent_xyz'));
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }
}
