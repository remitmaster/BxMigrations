<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Interfaces;

interface FileStorageInterface
{
    /** @return string[] */
    public function getMigrationFiles(string $dir): array;
    public function requireFile(string $path): void;
    public function getContent(string $path): string;
    public function putContent(string $path, string $content): void;
    public function exists(string $path): bool;
    public function delete(string $path): bool;
    public function move(string $from, string $to): bool;
    public function createDirIfItDoesNotExist(string $dir): void;
}
