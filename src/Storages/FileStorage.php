<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Storages;

use YunaWeb\BxMigrations\Interfaces\FileStorageInterface;

class FileStorage implements FileStorageInterface
{
    /** @return string[] — recursive, unsorted (caller sorts by basename) */
    public function getMigrationFiles(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob("{$dir}/*.php") ?: [];
        foreach (glob("{$dir}/*", GLOB_ONLYDIR) ?: [] as $subDir) {
            $files = array_merge($files, $this->getMigrationFiles($subDir));
        }

        return $files;
    }

    public function requireFile(string $path): void
    {
        require_once $path;
    }

    public function getContent(string $path): string
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException("Не удалось прочитать файл: {$path}");
        }
        return $content;
    }

    public function putContent(string $path, string $content): void
    {
        if (@file_put_contents($path, $content) === false) {
            throw new \RuntimeException("Не удалось записать файл: {$path}");
        }
    }

    public function exists(string $path): bool
    {
        return file_exists($path);
    }

    public function delete(string $path): bool
    {
        return unlink($path);
    }

    public function move(string $from, string $to): bool
    {
        return rename($from, $to);
    }

    public function createDirIfItDoesNotExist(string $dir): void
    {
        if (!is_dir($dir)) {
            mkdir($dir, 0o755, true);
        }
    }
}
