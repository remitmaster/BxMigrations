<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations;

use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;
use YunaWeb\BxMigrations\Exceptions\MigrationException;
use YunaWeb\BxMigrations\Exceptions\SkipHandlerException;
use YunaWeb\BxMigrations\Exceptions\StopHandlerException;
use YunaWeb\BxMigrations\Interfaces\DatabaseStorageInterface;
use YunaWeb\BxMigrations\Interfaces\FileStorageInterface;
use YunaWeb\BxMigrations\Interfaces\MigrationInterface;

class Migrator
{
    private OutputInterface $output;

    public function __construct(
        private array $config,
        private DatabaseStorageInterface $dbStorage,
        private FileStorageInterface $fileStorage,
        private TemplatesCollection $templates,
        ?OutputInterface $output = null,
    ) {
        $this->output = $output ?? new NullOutput();
        $this->applyDefaultFields();
    }

    private function applyDefaultFields(): void
    {
        foreach ($this->config['default_fields'] ?? [] as $class => $fields) {
            if (method_exists($class, 'setDefaultFields')) {
                $class::setDefaultFields($fields);
            }
        }
    }

    public function setOutput(OutputInterface $output): void
    {
        $this->output = $output;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getTemplates(): TemplatesCollection
    {
        return $this->templates;
    }

    public function getFileStorage(): FileStorageInterface
    {
        return $this->fileStorage;
    }

    public function install(): bool
    {
        if ($this->dbStorage->checkMigrationTableExistence()) {
            return false;
        }
        $this->dbStorage->createMigrationTable();
        return true;
    }

    public function createMigration(
        string $name,
        string $template = 'default',
        bool $replace = false,
        string $subDir = '',
    ): string {
        Helpers::assertMigrationName($name);
        $templatePath = $this->templates->selectTemplate($template);
        $content = $this->fileStorage->getContent($templatePath);

        $timestamp = date('Y_m_d_His') . '_' . substr(microtime(), 2, 6);
        $fileName = "{$timestamp}_{$name}.php";
        $className = Helpers::studly("{$name}_{$timestamp}");

        $content = str_replace('{{className}}', $className, $content);

        $dir = rtrim($this->config['dir'], '/');
        if ($subDir !== '') {
            $safe = trim($subDir, '/');
            if (str_contains($safe, '..') || str_contains($safe, '/..')) {
                throw new MigrationException("Недопустимый subDir: '{$subDir}'");
            }
            $dir .= '/' . $safe;
        }

        $this->fileStorage->createDirIfItDoesNotExist($dir);

        $filePath = "{$dir}/{$fileName}";

        if (!$replace && $this->fileStorage->exists($filePath)) {
            throw new MigrationException("Файл миграции уже существует: {$filePath}");
        }

        $this->fileStorage->putContent($filePath, $content);

        return $fileName;
    }

    /** @return string[] */
    public function runMigrations(): array
    {
        $migrations = $this->getMigrationsToRun();
        $ran = [];

        foreach ($migrations as $migration) {
            try {
                $this->runMigration($migration);
                $ran[] = $migration;
                $this->output->writeln("<info>Выполнена: {$migration}</info>");
            } catch (StopHandlerException) {
                break;
            } catch (SkipHandlerException) {
                continue;
            }
        }

        return $ran;
    }

    public function runMigration(string $file): void
    {
        $path = $this->getMigrationFilePath($file);
        $this->fileStorage->requireFile($path);

        $className = Helpers::getClassNameFromFile($file);
        /** @var MigrationInterface $migration */
        $migration = new $className();

        $this->checkTransactionAndRun($migration, function () use ($migration): void {
            $migration->up();
        });

        $this->logSuccessfulMigration($file);
    }

    public function rollbackMigration(string $file): void
    {
        $path = $this->getMigrationFilePath($file);
        $this->fileStorage->requireFile($path);

        $className = Helpers::getClassNameFromFile($file);
        /** @var MigrationInterface $migration */
        $migration = new $className();

        $this->checkTransactionAndRun($migration, function () use ($migration): void {
            $migration->down();
        });

        $this->removeSuccessfulMigrationFromLog($file);
    }

    /** @return string[] */
    public function getMigrationsToRun(): array
    {
        $all = $this->getAllMigrations();
        $ran = $this->getRanMigrations();

        return array_values(array_filter($all, fn ($m) => !in_array($m, $ran, true)));
    }

    /** @return string[] sorted by basename (chronological) */
    public function getAllMigrations(): array
    {
        $files = $this->fileStorage->getMigrationFiles($this->config['dir']);
        $names = array_map(fn ($f) => basename($f, '.php'), $files);
        sort($names);
        return $names;
    }

    /** @return string[] */
    public function getRanMigrations(): array
    {
        return $this->dbStorage->getRanMigrations();
    }

    public function doesMigrationFileExist(string $migration): bool
    {
        try {
            $this->getMigrationFilePath($migration);
            return true;
        } catch (MigrationException) {
            return false;
        }
    }

    public function deleteMigrationFile(string $migration): bool
    {
        $path = $this->getMigrationFilePath($migration);
        return $this->fileStorage->delete($path);
    }

    /** @param string[] $files */
    public function moveMigrationFiles(array $files, string $toDir): int
    {
        $this->fileStorage->createDirIfItDoesNotExist($toDir);
        $count = 0;

        foreach ($files as $file) {
            try {
                $from = $this->getMigrationFilePath($file);
                $to = rtrim($toDir, '/') . '/' . basename($from);
                if ($this->fileStorage->move($from, $to)) {
                    $count++;
                }
            } catch (MigrationException) {
                // file not found — skip
            }
        }

        return $count;
    }

    public function logSuccessfulMigration(string $migration): void
    {
        $this->dbStorage->logSuccessfulMigration($migration);
    }

    public function removeSuccessfulMigrationFromLog(string $migration): void
    {
        $this->dbStorage->removeSuccessfulMigrationFromLog($migration);
    }

    private function checkTransactionAndRun(MigrationInterface $migration, callable $callback): void
    {
        $useTransaction = $migration->useTransaction($this->config['use_transaction']);

        if ($useTransaction) {
            $this->dbStorage->startTransaction();
        }

        try {
            $callback();

            if ($useTransaction) {
                $this->dbStorage->commitTransaction();
            }
        } catch (\Throwable $e) {
            if ($useTransaction) {
                $this->dbStorage->rollbackTransaction();
            }
            throw $e;
        }
    }

    private function getMigrationFilePath(string $migration): string
    {
        Helpers::assertMigrationName(basename($migration, '.php'));
        $files = Helpers::rGlob($this->config['dir'], "{$migration}.php");

        if (count($files) === 0) {
            throw new MigrationException("Файл миграции не найден: {$migration}");
        }

        if (count($files) > 1) {
            throw new MigrationException("Найдено несколько файлов для миграции: {$migration}");
        }

        return $files[0];
    }
}
